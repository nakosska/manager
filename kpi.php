<?php
session_start();
require_once 'data.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SESSION['user_role'] != 'Директор') {
    header('Location: dashboard.php');
    exit;
}

$page_title = 'KPI';
include 'header.php';

// Загружаем данные
$storage = loadData();
$projects = $storage['projects'] ?? [];
$tasks = $storage['tasks'] ?? [];
$employees = $storage['employees'] ?? [];
$acts = $storage['acts'] ?? [];

// Расчет показателей
$total_projects = count($projects);
$active_projects = count(array_filter($projects, function($p) { 
    return ($p['status'] ?? '') == 'active'; 
}));

$total_budget = array_sum(array_column($projects, 'budget'));
$total_spent = array_sum(array_column($projects, 'spent'));

$total_tasks = count($tasks);
$completed_tasks = count(array_filter($tasks, function($t) { 
    return ($t['status'] ?? '') == 'done'; 
}));
$task_completion = $total_tasks > 0 ? round(($completed_tasks / $total_tasks) * 100) : 0;

$total_employees = count($employees);

$total_acts = array_sum(array_column($acts, 'sum'));
$paid_acts = array_sum(array_column(array_filter($acts, function($a) { 
    return ($a['status'] ?? '') == 'paid'; 
}), 'sum'));
?>

<div class="kpi-dashboard">
    <h2 class="kpi-title">📊 Панель ключевых показателей</h2>
    
    <div class="stats-grid">
        <div class="stat-card">
            <i class="fas fa-chart-line stat-icon blue"></i>
            <div>
                <div class="stat-value"><?php echo $active_projects; ?></div>
                <div class="stat-label">Активных проектов</div>
            </div>
        </div>
        
        <div class="stat-card">
            <i class="fas fa-folder stat-icon orange"></i>
            <div>
                <div class="stat-value"><?php echo $total_projects; ?></div>
                <div class="stat-label">Всего проектов</div>
            </div>
        </div>
        
        <div class="stat-card">
            <i class="fas fa-ruble-sign stat-icon green"></i>
            <div>
                <div class="stat-value"><?php echo number_format($total_budget/1000000, 1); ?> млн</div>
                <div class="stat-label">Общий бюджет</div>
            </div>
        </div>
        
        <div class="stat-card">
            <i class="fas fa-check-circle stat-icon blue"></i>
            <div>
                <div class="stat-value"><?php echo $task_completion; ?>%</div>
                <div class="stat-label">Выполнение задач</div>
            </div>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin: 30px 0;">
        <!-- Статистика по задачам -->
        <div style="background: white; border-radius: 12px; padding: 20px; border: 1px solid #e5e7eb;">
            <h3>📋 Статистика по задачам</h3>
            <table style="width: 100%; margin-top: 15px;">
                <tr>
                    <td>Всего задач:</td>
                    <td style="text-align: right; font-weight: bold;"><?php echo $total_tasks; ?></td>
                </tr>
                <tr>
                    <td>Выполнено:</td>
                    <td style="text-align: right; font-weight: bold; color: #10b981;"><?php echo $completed_tasks; ?></td>
                </tr>
                <tr>
                    <td>В работе:</td>
                    <td style="text-align: right; font-weight: bold; color: #f97316;"><?php echo count(array_filter($tasks, function($t) { return ($t['status'] ?? '') == 'inprogress'; })); ?></td>
                </tr>
                <tr>
                    <td>К выполнению:</td>
                    <td style="text-align: right; font-weight: bold; color: #6b7280;"><?php echo count(array_filter($tasks, function($t) { return ($t['status'] ?? '') == 'todo'; })); ?></td>
                </tr>
            </table>
        </div>
        
        <!-- Финансовая статистика -->
        <div style="background: white; border-radius: 12px; padding: 20px; border: 1px solid #e5e7eb;">
            <h3>💰 Финансовые показатели</h3>
            <table style="width: 100%; margin-top: 15px;">
                <tr>
                    <td>Общий бюджет:</td>
                    <td style="text-align: right; font-weight: bold;"><?php echo number_format($total_budget, 0); ?> ₽</td>
                </tr>
                <tr>
                    <td>Освоено:</td>
                    <td style="text-align: right; font-weight: bold; color: #f97316;"><?php echo number_format($total_spent, 0); ?> ₽</td>
                </tr>
                <tr>
                    <td>Остаток:</td>
                    <td style="text-align: right; font-weight: bold; color: #10b981;"><?php echo number_format($total_budget - $total_spent, 0); ?> ₽</td>
                </tr>
                <tr>
                    <td>Освоение:</td>
                    <td style="text-align: right; font-weight: bold;"><?php echo $total_budget > 0 ? round(($total_spent/$total_budget)*100) : 0; ?>%</td>
                </tr>
            </table>
        </div>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
        <!-- Акты -->
        <div style="background: white; border-radius: 12px; padding: 20px; border: 1px solid #e5e7eb;">
            <h3>📄 Акты</h3>
            <table style="width: 100%; margin-top: 15px;">
                <tr>
                    <td>Всего актов:</td>
                    <td style="text-align: right; font-weight: bold;"><?php echo count($acts); ?></td>
                </tr>
                <tr>
                    <td>На сумму:</td>
                    <td style="text-align: right; font-weight: bold;"><?php echo number_format($total_acts, 0); ?> ₽</td>
                </tr>
                <tr>
                    <td>Оплачено:</td>
                    <td style="text-align: right; font-weight: bold; color: #10b981;"><?php echo number_format($paid_acts, 0); ?> ₽</td>
                </tr>
                <tr>
                    <td>Ожидает оплаты:</td>
                    <td style="text-align: right; font-weight: bold; color: #f97316;"><?php echo number_format($total_acts - $paid_acts, 0); ?> ₽</td>
                </tr>
            </table>
        </div>
        
        <!-- Сотрудники -->
        <div style="background: white; border-radius: 12px; padding: 20px; border: 1px solid #e5e7eb;">
            <h3>👥 Сотрудники</h3>
            <table style="width: 100%; margin-top: 15px;">
                <tr>
                    <td>Всего сотрудников:</td>
                    <td style="text-align: right; font-weight: bold;"><?php echo $total_employees; ?></td>
                </tr>
                <tr>
                    <td>Прорабов:</td>
                    <td style="text-align: right; font-weight: bold;"><?php echo count(array_filter($employees, function($e) { return $e['role'] == 'Прораб'; })); ?></td>
                </tr>
                <tr>
                    <td>Менеджеров:</td>
                    <td style="text-align: right; font-weight: bold;"><?php echo count(array_filter($employees, function($e) { return $e['role'] == 'Менеджер'; })); ?></td>
                </tr>
                <tr>
                    <td>Бухгалтеров:</td>
                    <td style="text-align: right; font-weight: bold;"><?php echo count(array_filter($employees, function($e) { return $e['role'] == 'Бухгалтер'; })); ?></td>
                </tr>
            </table>
        </div>
    </div>

    <!-- Эффективность сотрудников -->
    <div style="background: white; border-radius: 12px; padding: 20px; margin-top: 20px; border: 1px solid #e5e7eb;">
        <h3>📈 Эффективность прорабов</h3>
        <table style="width: 100%; margin-top: 15px; border-collapse: collapse;">
            <thead>
                <tr style="background: #f8fafc;">
                    <th style="padding: 10px; text-align: left;">Сотрудник</th>
                    <th style="padding: 10px; text-align: center;">Задач</th>
                    <th style="padding: 10px; text-align: center;">Выполнено</th>
                    <th style="padding: 10px; text-align: center;">Эффективность</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $prorabs = array_filter($employees, function($e) { return $e['role'] == 'Прораб'; });
                foreach ($prorabs as $emp): 
                    $emp_tasks = array_filter($tasks, function($t) use ($emp) {
                        return ($t['assignee_id'] ?? 0) == $emp['id'];
                    });
                    $total = count($emp_tasks);
                    $completed = count(array_filter($emp_tasks, function($t) { 
                        return ($t['status'] ?? '') == 'done'; 
                    }));
                    $efficiency = $total > 0 ? round(($completed / $total) * 100) : 0;
                ?>
                <tr style="border-bottom: 1px solid #e5e7eb;">
                    <td style="padding: 10px;"><?php echo htmlspecialchars($emp['name']); ?></td>
                    <td style="padding: 10px; text-align: center;"><?php echo $total; ?></td>
                    <td style="padding: 10px; text-align: center;"><?php echo $completed; ?></td>
                    <td style="padding: 10px; text-align: center;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <div style="flex: 1; height: 8px; background: #e5e7eb; border-radius: 4px;">
                                <div style="width: <?php echo $efficiency; ?>%; height: 100%; background: #f97316; border-radius: 4px;"></div>
                            </div>
                            <span style="min-width: 45px;"><?php echo $efficiency; ?>%</span>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'footer.php'; ?>