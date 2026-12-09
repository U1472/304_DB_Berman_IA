<?php

declare(strict_types=1);

require __DIR__ . '/students_repository.php';

$currentYear = (int)date('Y');
$availableGroupNumbers = [];
$selectedGroupNumber = null;
$students = [];
$errorMessage = null;

try {
    $database = createStudentsDatabase();
    $availableGroupNumbers = fetchActiveGroupNumbers($database, $currentYear);

    $requestedGroupNumber = $_GET['group'] ?? '';
    if (is_string($requestedGroupNumber) && $requestedGroupNumber !== '') {
        if (isset($availableGroupNumbers[$requestedGroupNumber])) {
            $selectedGroupNumber = $requestedGroupNumber;
        } else {
            $errorMessage = "Некорректный номер группы: {$requestedGroupNumber}";
        }
    }

    $selectedGroup = $selectedGroupNumber !== null
        ? $availableGroupNumbers[$selectedGroupNumber]
        : null;

    $students = fetchStudents($database, $currentYear, $selectedGroup);
} catch (Throwable $exception) {
    $errorMessage = 'Не удалось получить данные из базы данных: ' . $exception->getMessage();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Список студентов</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 2rem;
            color: #222;
        }
        h1 {
            font-size: 1.5rem;
        }
        .error {
            color: #b00020;
            border: 1px solid #b00020;
            background: #fdecea;
            padding: 0.5rem 0.75rem;
        }
        .filter {
            margin: 1rem 0;
        }
        .filter select,
        .filter button {
            font-size: 1rem;
            padding: 0.25rem 0.5rem;
        }
        table {
            border-collapse: collapse;
            width: 100%;
        }
        th, td {
            border: 1px solid #444;
            padding: 0.4rem 0.75rem;
            text-align: left;
        }
        th {
            background: #eeeeee;
        }
        tbody tr:nth-child(even) {
            background: #f7f7f7;
        }
    </style>
</head>
<body>
    <h1>Список студентов действующих групп</h1>

    <?php if ($errorMessage !== null): ?>
        <p class="error"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form class="filter" method="get" action="index.php">
        <label for="group">Номер группы:</label>
        <select name="group" id="group" onchange="this.form.submit()">
            <option value="">Все группы</option>
            <?php foreach ($availableGroupNumbers as $groupNumber => $group): ?>
                <option value="<?= htmlspecialchars((string)$groupNumber, ENT_QUOTES, 'UTF-8') ?>"
                    <?= (string)$groupNumber === $selectedGroupNumber ? 'selected' : '' ?>>
                    <?= htmlspecialchars((string)$groupNumber, ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Показать</button>
    </form>

    <?php if ($students === []): ?>
        <p>Студенты не найдены.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Группа</th>
                    <th>Направление подготовки</th>
                    <th>ФИО</th>
                    <th>Пол</th>
                    <th>Дата рождения</th>
                    <th>Студенческий билет</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as $student): ?>
                    <tr>
                        <td><?= htmlspecialchars($student['group_number'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($student['direction'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($student['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($student['gender'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($student['birthday'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($student['ticket'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
