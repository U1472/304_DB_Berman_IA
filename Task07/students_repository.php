<?php

declare(strict_types=1);

const STUDENTS_DATABASE_FILE = __DIR__ . '/students.db';

function createStudentsDatabase(string $databaseFile = STUDENTS_DATABASE_FILE): PDO
{
    if (!is_file($databaseFile)) {
        throw new RuntimeException("Файл базы данных не найден: {$databaseFile}");
    }

    $database = new PDO('sqlite:' . $databaseFile);
    $database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $database->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    return $database;
}

function formatGroupNumber(int $course, int $suffix): string
{
    return $course . str_pad((string)$suffix, 2, '0', STR_PAD_LEFT);
}

function fetchActiveGroupNumbers(PDO $database, int $currentYear): array
{
    $statement = $database->prepare(
        'SELECT DISTINCT
                (:current_year - group_year + 1) AS course,
                group_suffix AS suffix
         FROM Groups
         WHERE group_year <= :current_year
         ORDER BY course, suffix'
    );

    $statement->bindValue(':current_year', $currentYear, PDO::PARAM_INT);
    $statement->execute();

    $groupNumbers = [];
    foreach ($statement->fetchAll() as $row) {
        $course = (int)$row['course'];
        $suffix = (int)$row['suffix'];
        $groupNumbers[formatGroupNumber($course, $suffix)] = [
            'course' => $course,
            'suffix' => $suffix,
        ];
    }

    return $groupNumbers;
}

function formatGender(string $gender): string
{
    return match ($gender) {
        'male' => 'муж.',
        'female' => 'жен.',
        default => $gender,
    };
}

/**
 * @param array{course: int, suffix: int}|null $group конкретная группа или null — все группы
 * @return list<array{
 *     group_number: string,
 *     direction: string,
 *     full_name: string,
 *     gender: string,
 *     birthday: string,
 *     ticket: string
 * }>
 */
function fetchStudents(PDO $database, int $currentYear, ?array $group = null): array
{
    $query = 'SELECT
                  (:current_year - g.group_year + 1) AS course,
                  g.group_suffix AS suffix,
                  d.field_name AS direction,
                  s.second_name,
                  s.first_name,
                  s.middle_name,
                  s.gender,
                  s.birthday,
                  s.ID AS ticket
              FROM Students AS s
              INNER JOIN Groups AS g ON g.ID = s.group_id
              INNER JOIN Directions AS d ON d.ID = g.direction_id
              WHERE g.group_year <= :current_year';

    if ($group !== null) {
        $query .= '
              AND (:current_year - g.group_year + 1) = :selected_course
              AND g.group_suffix = :selected_suffix';
    }

    $query .= '
              ORDER BY course, suffix, s.second_name, s.first_name, s.middle_name';

    $statement = $database->prepare($query);

    $statement->bindValue(':current_year', $currentYear, PDO::PARAM_INT);

    if ($group !== null) {
        $statement->bindValue(':selected_course', $group['course'], PDO::PARAM_INT);
        $statement->bindValue(':selected_suffix', $group['suffix'], PDO::PARAM_INT);
    }

    $statement->execute();

    $students = [];
    foreach ($statement->fetchAll() as $row) {
        $fullName = trim(
            $row['second_name'] . ' ' . $row['first_name'] . ' ' . ($row['middle_name'] ?? '')
        );

        $students[] = [
            'group_number' => formatGroupNumber((int)$row['course'], (int)$row['suffix']),
            'direction' => $row['direction'],
            'full_name' => $fullName,
            'gender' => formatGender($row['gender']),
            'birthday' => $row['birthday'],
            'ticket' => (string)$row['ticket'],
        ];
    }

    return $students;
}
