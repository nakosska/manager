<?php
session_start();
require_once 'config/database.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

class SimpleExcelExport {
    
    /**
     * Экспорт финансового отчета
     */
    public static function exportFinancial($startDate = null, $endDate = null) {
        $db = Database::getInstance()->getConnection();
        
        $sql = "
            SELECT 
                a.number,
                a.date,
                p.name as project_name,
                p.client,
                a.sum,
                a.status
            FROM acts a
            LEFT JOIN projects p ON a.project_id = p.id
            WHERE 1=1
        ";
        $params = [];
        
        if ($startDate && $endDate) {
            $sql .= " AND a.date BETWEEN ? AND ?";
            $params = [$startDate, $endDate];
        }
        
        $sql .= " ORDER BY a.date DESC";
        
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $acts = $stmt->fetchAll();
        
        // Имя файла
        $filename = 'financial_report_' . date('Y-m-d_His') . '.csv';
        
        // Заголовки для скачивания
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        
        // BOM для UTF-8
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // ЗАГОЛОВОК ОТЧЕТА (объединенные ячейки в Excel не поддерживаются в CSV, 
        // поэтому просто пишем в первую колонку)
        fputcsv($output, ['ФИНАНСОВЫЙ ОТЧЕТ'], ';');
        
        if ($startDate && $endDate) {
            fputcsv($output, ["Период: с {$startDate} по {$endDate}"], ';');
        }
        
        fputcsv($output, [], ';'); // Пустая строка
        
        // ЗАГОЛОВКИ ТАБЛИЦЫ - КАЖДЫЙ В ОТДЕЛЬНОЙ КОЛОНКЕ
        fputcsv($output, [
            '№ акта',
            'Дата',
            'Проект',
            'Клиент',
            'Сумма (₽)',
            'Статус'
        ], ';');
        
        // ДАННЫЕ
        $totalSum = 0;
        $paidSum = 0;
        
        foreach ($acts as $act) {
            $statusText = $act['status'] == 'paid' ? 'Оплачено' : 'Ожидание';
            
            // КАЖДОЕ ЗНАЧЕНИЕ В ОТДЕЛЬНОЙ КОЛОНКЕ
            fputcsv($output, [
                $act['number'],
                $act['date'],
                $act['project_name'],
                $act['client'],
                number_format($act['sum'], 2, '.', ''),
                $statusText
            ], ';');
            
            $totalSum += $act['sum'];
            if ($act['status'] == 'paid') {
                $paidSum += $act['sum'];
            }
        }
        
        // ИТОГИ
        fputcsv($output, [], ';');
        fputcsv($output, ['', '', '', 'ИТОГО:', number_format($totalSum, 2, '.', '') . ' ₽'], ';');
        fputcsv($output, ['', '', '', 'Оплачено:', number_format($paidSum, 2, '.', '') . ' ₽'], ';');
        fputcsv($output, ['', '', '', 'Ожидает оплаты:', number_format($totalSum - $paidSum, 2, '.', '') . ' ₽'], ';');
        
        fclose($output);
        exit;
    }
    
    /**
     * Экспорт отчета по проектам
     */
    public static function exportProjects() {
        $db = Database::getInstance()->getConnection();
        
        $stmt = $db->query("
            SELECT 
                p.name,
                p.address,
                p.client,
                p.status,
                p.progress,
                p.budget,
                p.spent,
                p.deadline,
                u.name as manager_name,
                (SELECT COUNT(*) FROM tasks WHERE project_id = p.id) as total_tasks,
                (SELECT COUNT(*) FROM tasks WHERE project_id = p.id AND status = 'done') as completed_tasks
            FROM projects p
            LEFT JOIN users u ON p.manager_id = u.id
            ORDER BY p.created_at DESC
        ");
        $projects = $stmt->fetchAll();
        
        $filename = 'projects_report_' . date('Y-m-d_His') . '.csv';
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Заголовок отчета
        fputcsv($output, ['ОТЧЕТ ПО ПРОЕКТАМ'], ';');
        fputcsv($output, ['Дата формирования: ' . date('d.m.Y H:i')], ';');
        fputcsv($output, [], ';');
        
        // ЗАГОЛОВКИ ТАБЛИЦЫ - В ОТДЕЛЬНЫХ КОЛОНКАХ
        fputcsv($output, [
            'Название',
            'Адрес',
            'Клиент',
            'Статус',
            'Прогресс (%)',
            'Бюджет (₽)',
            'Потрачено (₽)',
            'Остаток (₽)',
            'Дедлайн',
            'Менеджер',
            'Задач всего',
            'Выполнено'
        ], ';');
        
        $statusMap = [
            'planning' => 'Планирование',
            'active' => 'Активен',
            'pause' => 'На паузе',
            'completed' => 'Завершен'
        ];
        
        foreach ($projects as $proj) {
            fputcsv($output, [
                $proj['name'],
                $proj['address'] ?? '',
                $proj['client'] ?? '',
                $statusMap[$proj['status']] ?? $proj['status'],
                $proj['progress'] . '%',
                number_format($proj['budget'], 2, '.', ''),
                number_format($proj['spent'], 2, '.', ''),
                number_format($proj['budget'] - $proj['spent'], 2, '.', ''),
                $proj['deadline'] ? date('d.m.Y', strtotime($proj['deadline'])) : '',
                $proj['manager_name'] ?? '',
                $proj['total_tasks'],
                $proj['completed_tasks']
            ], ';');
        }
        
        fclose($output);
        exit;
    }
    
    /**
     * Экспорт задач
     */
    public static function exportTasks($projectId = null) {
        $db = Database::getInstance()->getConnection();
        
        $sql = "
            SELECT 
                t.title,
                t.description,
                p.name as project_name,
                u.name as assignee_name,
                t.deadline,
                t.status,
                t.priority,
                t.created_at
            FROM tasks t
            LEFT JOIN projects p ON t.project_id = p.id
            LEFT JOIN users u ON t.assignee_id = u.id
        ";
        $params = [];
        
        if ($projectId) {
            $sql .= " WHERE t.project_id = ?";
            $params = [$projectId];
        }
        
        $sql .= " ORDER BY t.deadline ASC";
        
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $tasks = $stmt->fetchAll();
        
        $filename = 'tasks_report_' . date('Y-m-d_His') . '.csv';
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        $output = fopen('php://output', 'w');
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        fputcsv($output, ['ОТЧЕТ ПО ЗАДАЧАМ'], ';');
        fputcsv($output, ['Дата формирования: ' . date('d.m.Y H:i')], ';');
        fputcsv($output, [], ';');
        
        // ЗАГОЛОВКИ - В ОТДЕЛЬНЫХ КОЛОНКАХ
        fputcsv($output, [
            'Задача',
            'Описание',
            'Проект',
            'Исполнитель',
            'Дедлайн',
            'Статус',
            'Приоритет',
            'Создана'
        ], ';');
        
        $statusMap = [
            'todo' => 'К выполнению',
            'inprogress' => 'В работе',
            'review' => 'На проверке',
            'done' => 'Выполнено'
        ];
        
        $priorityMap = [
            'low' => 'Низкий',
            'medium' => 'Средний',
            'high' => 'Высокий'
        ];
        
        foreach ($tasks as $task) {
            fputcsv($output, [
                $task['title'],
                $task['description'] ?? '',
                $task['project_name'] ?? '',
                $task['assignee_name'] ?? 'Не назначен',
                $task['deadline'] ? date('d.m.Y', strtotime($task['deadline'])) : '',
                $statusMap[$task['status']] ?? $task['status'],
                $priorityMap[$task['priority']] ?? $task['priority'],
                $task['created_at'] ? date('d.m.Y', strtotime($task['created_at'])) : ''
            ], ';');
        }
        
        fclose($output);
        exit;
    }
}

// Обработка запросов
$action = $_GET['action'] ?? '';

if ($action == 'financial') {
    $startDate = $_GET['start_date'] ?? null;
    $endDate = $_GET['end_date'] ?? null;
    SimpleExcelExport::exportFinancial($startDate, $endDate);
} elseif ($action == 'projects') {
    SimpleExcelExport::exportProjects();
} elseif ($action == 'tasks') {
    $projectId = $_GET['project_id'] ?? null;
    SimpleExcelExport::exportTasks($projectId);
} else {
    // Показываем форму выбора
    $page_title = 'Экспорт отчетов';
    include 'header.php';
    ?>
    
    <div class="export-container">
        <h2>📊 Экспорт отчетов</h2>
        
        <div class="export-options">
            <div class="export-card">
                <i class="fas fa-file-invoice"></i>
                <h3>Финансовый отчет</h3>
                <p>Экспорт всех актов и финансовых операций</p>
                <form method="GET" action="export_excel.php">
                    <input type="hidden" name="action" value="financial">
                    <div class="form-group">
                        <label>С даты (необязательно)</label>
                        <input type="date" name="start_date">
                    </div>
                    <div class="form-group">
                        <label>По дату (необязательно)</label>
                        <input type="date" name="end_date">
                    </div>
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-download"></i> Скачать CSV
                    </button>
                </form>
            </div>
            
            <div class="export-card">
                <i class="fas fa-folder"></i>
                <h3>Отчет по проектам</h3>
                <p>Список всех проектов с бюджетом и прогрессом</p>
                <a href="export_excel.php?action=projects" class="btn-primary">
                    <i class="fas fa-download"></i> Скачать CSV
                </a>
            </div>
            
            <div class="export-card">
                <i class="fas fa-tasks"></i>
                <h3>Отчет по задачам</h3>
                <p>Список всех задач со статусами</p>
                <a href="export_excel.php?action=tasks" class="btn-primary">
                    <i class="fas fa-download"></i> Скачать CSV
                </a>
            </div>
        </div>
        
        <div class="export-note">
            <i class="fas fa-info-circle"></i>
            <p>Файлы сохраняются в формате CSV с разделителем ";" (точка с запятой). 
            При открытии в Excel все данные будут в отдельных колонках.</p>
        </div>
    </div>
    
    <style>
    .export-container {
        max-width: 1200px;
        margin: 0 auto;
    }
    
    .export-options {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 30px;
        margin: 30px 0;
    }
    
    .export-card {
        background: white;
        border-radius: 12px;
        padding: 25px;
        border: 1px solid #e5e7eb;
        text-align: center;
    }
    
    .export-card i {
        font-size: 48px;
        color: #f97316;
        margin-bottom: 15px;
    }
    
    .export-card h3 {
        margin-bottom: 10px;
        color: #1f2937;
    }
    
    .export-card p {
        color: #6b7280;
        margin-bottom: 20px;
    }
    
    .export-card .form-group {
        text-align: left;
        margin-bottom: 15px;
    }
    
    .export-card .form-group input {
        width: 100%;
        padding: 8px;
        border: 1px solid #e5e7eb;
        border-radius: 6px;
    }
    
    .export-card .btn-primary {
        margin-top: 10px;
        width: 100%;
        justify-content: center;
        background: #f97316;
        color: white;
        border: none;
        padding: 12px;
        border-radius: 8px;
        cursor: pointer;
        font-size: 16px;
    }
    
    .export-note {
        background: #f0f9ff;
        border: 1px solid #bae6fd;
        border-radius: 8px;
        padding: 15px 20px;
        display: flex;
        align-items: center;
        gap: 15px;
        margin-top: 20px;
    }
    
    .export-note i {
        font-size: 24px;
        color: #0284c7;
    }
    
    .export-note p {
        margin: 0;
        color: #0369a1;
    }
    </style>
    
    <?php
    include 'footer.php';
}
?>