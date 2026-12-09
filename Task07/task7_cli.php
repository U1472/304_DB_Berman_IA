<?php

declare(strict_types=1);

require __DIR__ . '/students_repository.php';

function readSelectedGroupNumber(array $availableGroupNumbers): ?string
{
    echo 'Доступные номера групп: ' . implode(', ', array_keys($availableGroupNumbers)) . PHP_EOL;

    while (true) {
        echo 'Введите номер группы (Enter — все группы): ';

        $input = fgets(STDIN);
        if ($input === false) {
            return null;
        }

        $input = trim($input);
        if ($input === '') {
            return null;
        }

        if (isset($availableGroupNumbers[$input])) {
            return $input;
        }

        echo "Некорректный номер группы «{$input}». Повторите ввод." . PHP_EOL;
    }
}

/**
 * @param list<array{
 *     group_number: string,
 *     direction: string,
 *     full_name: string,
 *     gender: string,
 *     birthday: string,
 *     ticket: string
 * }> $students
 */
function renderStudentsTable(array $students): void
{
    if ($students === []) {
        echo 'Студенты не найдены.' . PHP_EOL;
        return;
    }

    $headers = ['Группа', 'Направление подготовки', 'ФИО', 'Пол', 'Дата рождения', 'Студенческий билет'];

    $rows = [];
    foreach ($students as $student) {
        $rows[] = [
            $student['group_number'],
            $student['direction'],
            $student['full_name'],
            $student['gender'],
            $student['birthday'],
            $student['ticket'],
        ];
    }

    $columnWidths = [];
    foreach ($headers as $index => $header) {
        $columnWidths[$index] = mb_strlen($header);
    }
    foreach ($rows as $row) {
        foreach ($row as $index => $cell) {
            $columnWidths[$index] = max($columnWidths[$index], mb_strlen($cell));
        }
    }

    $renderSeparator = static function (string $left, string $middle, string $right) use ($columnWidths): string {
        $segments = array_map(
            static fn (int $width): string => str_repeat('─', $width + 2),
            $columnWidths
        );

        return $left . implode($middle, $segments) . $right;
    };

    $renderRow = static function (array $cells) use ($columnWidths): string {
        $paddedCells = [];
        foreach ($cells as $index => $cell) {
            $paddedCells[] = ' ' . $cell . str_repeat(' ', $columnWidths[$index] - mb_strlen($cell)) . ' ';
        }

        return '│' . implode('│', $paddedCells) . '│';
    };

    echo $renderSeparator('┌', '┬', '┐') . PHP_EOL;
    echo $renderRow($headers) . PHP_EOL;
    echo $renderSeparator('├', '┼', '┤') . PHP_EOL;
    foreach ($rows as $row) {
        echo $renderRow($row) . PHP_EOL;
    }
    echo $renderSeparator('└', '┴', '┘') . PHP_EOL;
}

function main(): void
{
    $currentYear = (int)date('Y');

    try {
        $database = createStudentsDatabase();
    } catch (RuntimeException $exception) {
        fwrite(STDERR, $exception->getMessage() . PHP_EOL);
        exit(1);
    }

    $availableGroupNumbers = fetchActiveGroupNumbers($database, $currentYear);
    $selectedGroupNumber = readSelectedGroupNumber($availableGroupNumbers);

    $selectedGroup = $selectedGroupNumber !== null
        ? $availableGroupNumbers[$selectedGroupNumber]
        : null;

    $students = fetchStudents($database, $currentYear, $selectedGroup);

    renderStudentsTable($students);
}

main();
