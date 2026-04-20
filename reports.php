<?php
require_once 'vendor/autoload.php'; // Для PhpSpreadsheet

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class ReportGenerator {
    private $db;
    private $user;
    
    public function __construct($userId) {
        $this->db = Database::getInstance()->getConnection();
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $this->user = $stmt->fetch();
    }
    
    public function generateFinancialReport($startDate = null, $endDate = null) {
        $params = [];
        $whereClause = "";
        
        if ($startDate && $endDate) {
            $whereClause = "WHERE a.date BETWEEN ? AND ?";
            $params = [$startDate, $endDate];
        }
        
        $stmt = $this->db->prepare("
            SELECT 
                a.*,
                p.name as project_name,
                p.client as client_name
            FROM acts a
            LEFT JOIN projects p ON a.project_id = p.id
            {$whereClause}
            ORDER BY a.date DESC
        ");
        $stmt->execute($params);
        $acts = $stmt->fetchAll();
        
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Заголовок
        $sheet->setCellValue('A1', 'Финансовый отчет');
        $sheet->mergeCells('A1:F1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        
        if ($startDate && $endDate) {
            $sheet->setCellValue('A2', "Период: с {$startDate} по {$endDate}");
            $sheet->mergeCells('A2:F2');
            $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        
        // Заголовки таблицы
        $headers = ['№ акта', 'Дата', 'Проект', 'Клиент', 'Сумма', 'Статус'];
        $column = 'A';
        $row = $startDate ? 4 : 3;
        
        foreach ($headers as $header) {
            $sheet->setCellValue($column . $row, $header);
            $column++;
        }
        
        $headerStyle = [
            'font' => ['bold' => true],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => 'F97316']
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN]
            ]
        ];
        $sheet->getStyle('A' . $row . ':F' . $row)->applyFromArray($headerStyle);
        
        // Данные
        $totalSum = 0;
        $paidSum = 0;
        $row++;
        
        foreach ($acts as $act) {
            $sheet->setCellValue('A' . $row, $act['number']);
            $sheet->setCellValue('B' . $row, $act['date']);
            $sheet->setCellValue('C' . $row, $act['project_name']);
            $sheet->setCellValue('D' . $row, $act['client_name']);
            $sheet->setCellValue('E' . $row, $act['sum']);
            $sheet->setCellValue('F' . $row, $act['status'] == 'paid' ? 'Оплачено' : 'Ожидание');
            
            $totalSum += $act['sum'];
            if ($act['status'] == 'paid') {
                $paidSum += $act['sum'];
            }
            
            $row++;
        }
        
        // Итоги
        $row++;
        $sheet->setCellValue('D' . $row, 'ИТОГО:');
        $sheet->setCellValue('E' . $row, $totalSum);
        $sheet->getStyle('D' . $row . ':E' . $row)->getFont()->setBold(true);
        
        $row++;
        $sheet->setCellValue('D' . $row, 'Оплачено:');
        $sheet->setCellValue('E' . $row, $paidSum);
        
        $row++;
        $sheet->setCellValue('D' . $row, 'Ожидает оплаты:');
        $sheet->setCellValue('E' . $row, $totalSum - $paidSum);
        
        // Авторазмер колонок
        foreach (range('A', 'F') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        // Формат сумм
        $sheet->getStyle('E4:E' . ($row - 4))->getNumberFormat()->setFormatCode('#,##0.00 ₽');
        $sheet->getStyle('E' . ($row - 3) . ':E' . $row)->getNumberFormat()->setFormatCode('#,##0.00 ₽');
        
        $filename = 'financial_report_' . date('Y-m-d_His') . '.xlsx';
        $filepath = __DIR__ . '/reports/' . $filename;
        
        if (!is_dir(__DIR__ . '/reports')) {
            mkdir(__DIR__ . '/reports', 0777, true);
        }
        
        $writer = new Xlsx($spreadsheet);
        $writer->save($filepath);
        
        // Сохраняем информацию о отчете в БД
        $stmt = $this->db->prepare("
            INSERT INTO reports (user_id, type, title, file_path, filters, created_at)
            VALUES (?, 'financial', 'Финансовый отчет', ?, ?, NOW())
        ");
        $filters = json_encode(['start_date' => $startDate, 'end_date' => $endDate]);
        $stmt->execute([$this->user['id'], $filename, $filters]);
        
        return [
            'filename' => $filename,
            'filepath' => $filepath,
            'total_sum' => $totalSum,
            'paid_sum' => $paidSum
        ];
    }
    
    public function generateProjectReport($projectId) {
        // Получаем информацию о проекте
        $stmt = $this->db->prepare("
            SELECT p.*, u.name as manager_name
            FROM projects p
            LEFT JOIN users u ON p.manager_id = u.id
            WHERE p.id = ?
        ");
        $stmt->execute([$projectId]);
        $project = $stmt->fetch();
        
        if (!$project) {
            throw new Exception('Проект не найден');
        }
        
        // Получаем задачи проекта
        $stmt = $this->db->prepare("
            SELECT t.*, u.name as assignee_name
            FROM tasks t
            LEFT JOIN users u ON t.assignee_id = u.id
            WHERE t.project_id = ?
            ORDER BY t.status, t.deadline
        ");
        $stmt->execute([$projectId]);
        $tasks = $stmt->fetchAll();
        
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Информация о проекте
        $sheet->setCellValue('A1', 'Отчет по проекту');
        $sheet->mergeCells('A1:E1');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        
        $sheet->setCellValue('A3', 'Название проекта:');
        $sheet->setCellValue('B3', $project['name']);
        $sheet->setCellValue('A4', 'Адрес:');
        $sheet->setCellValue('B4', $project['address']);
        $sheet->setCellValue('A5', 'Клиент:');
        $sheet->setCellValue('B5', $project['client']);
        $sheet->setCellValue('A6', 'Менеджер:');
        $sheet->setCellValue('B6', $project['manager_name']);
        $sheet->setCellValue('A7', 'Бюджет:');
        $sheet->setCellValue('B7', number_format($project['budget'], 2) . ' ₽');
        $sheet->setCellValue('A8', 'Прогресс:');
        $sheet->setCellValue('B8', $project['progress'] . '%');
        
        // Задачи
        $row = 10;
        $sheet->setCellValue('A' . $row, 'Задачи проекта');
        $sheet->mergeCells('A' . $row . ':E' . $row);
        $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(14);
        
        $row++;
        $headers = ['Задача', 'Исполнитель', 'Дедлайн', 'Статус', 'Приоритет'];
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . $row, $header);
            $col++;
        }
        
        $headerStyle = [
            'font' => ['bold' => true],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F97316']]
        ];
        $sheet->getStyle('A' . $row . ':E' . $row)->applyFromArray($headerStyle);
        
        $row++;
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
            $sheet->setCellValue('A' . $row, $task['title']);
            $sheet->setCellValue('B' . $row, $task['assignee_name']);
            $sheet->setCellValue('C' . $row, $task['deadline']);
            $sheet->setCellValue('D' . $row, $statusMap[$task['status']] ?? $task['status']);
            $sheet->setCellValue('E' . $row, $priorityMap[$task['priority']] ?? $task['priority']);
            $row++;
        }
        
        foreach (range('A', 'E') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        $filename = 'project_report_' . $projectId . '_' . date('Y-m-d_His') . '.xlsx';
        $filepath = __DIR__ . '/reports/' . $filename;
        
        if (!is_dir(__DIR__ . '/reports')) {
            mkdir(__DIR__ . '/reports', 0777, true);
        }
        
        $writer = new Xlsx($spreadsheet);
        $writer->save($filepath);
        
        $stmt = $this->db->prepare("
            INSERT INTO reports (user_id, type, title, file_path, filters, created_at)
            VALUES (?, 'project', ?, ?, ?, NOW())
        ");
        $filters = json_encode(['project_id' => $projectId]);
        $stmt->execute([$this->user['id'], $project['name'], $filename, $filters]);
        
        return [
            'filename' => $filename,
            'filepath' => $filepath
        ];
    }
    
    public function exportTo1C($startDate = null, $endDate = null) {
        $params = [];
        $whereClause = "";
        
        if ($startDate && $endDate) {
            $whereClause = "WHERE date BETWEEN ? AND ?";
            $params = [$startDate, $endDate];
        }
        
        $stmt = $this->db->prepare("
            SELECT 
                a.number as 'НомерАкта',
                a.date as 'Дата',
                p.name as 'Проект',
                p.client as 'Контрагент',
                a.sum as 'Сумма',
                CASE 
                    WHEN a.status = 'paid' THEN 'Оплачен'
                    ELSE 'Не оплачен'
                END as 'СтатусОплаты',
                a.type as 'ВидОперации'
            FROM acts a
            LEFT JOIN projects p ON a.project_id = p.id
            {$whereClause}
            ORDER BY a.date DESC
        ");
        $stmt->execute($params);
        $acts = $stmt->fetchAll();
        
        // Создаем XML для 1С
        $xml = new SimpleXMLElement('<?xml version="1.0" encoding="UTF-8"?><Документы></Документы>');
        
        foreach ($acts as $act) {
            $doc = $xml->addChild('Документ');
            foreach ($act as $key => $value) {
                $doc->addChild($key, htmlspecialchars($value ?? ''));
            }
        }
        
        $filename = 'export_1c_' . date('Y-m-d_His') . '.xml';
        $filepath = __DIR__ . '/exports/' . $filename;
        
        if (!is_dir(__DIR__ . '/exports')) {
            mkdir(__DIR__ . '/exports', 0777, true);
        }
        
        $xml->asXML($filepath);
        
        return [
            'filename' => $filename,
            'filepath' => $filepath,
            'count' => count($acts)
        ];
    }
}