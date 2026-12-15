<?php

declare(strict_types=1);

namespace App\Services\SqlDoctor;

use InvalidArgumentException;

final class QueryValidator
{
    private const TABLES = [
        'orders',
        'customers',
        'products',
    ];

    public function validate(string $sql): string
    {
        $sql = trim($sql);

        if ($sql === '' || strlen($sql) > 4000) {
            throw new InvalidArgumentException(
                'Invalid query length.'
            );
        }

        if (str_ends_with($sql, ';')) {
            $sql = rtrim(substr($sql, 0, -1));
        }

        $identifier = '[a-zA-Z_][a-zA-Z0-9_]{0,63}';

        $column = $identifier;

        $literal = "(?:[0-9]{1,14}(?:\.[0-9]{1,6})?"
            . "|'[a-zA-Z0-9 _.,:%-]{0,100}'|NULL)";

        $aggregate = "(?:COUNT|SUM|AVG|MIN|MAX)"
            . "\s*\(\s*(?:$column|\*)\s*\)";

        $projection = "(?:$aggregate|$column)";

        $selection = "(?:\*|$projection"
            . "(?:\s*,\s*$projection){0,19})";

        $predicate = "(?:$column\s*"
            . "(?:<=|>=|<>|!=|=|<|>|LIKE)\s*$literal"
            . "|$column\s+IS\s+(?:NOT\s+)?NULL)";

        $where = "$predicate"
            . "(?:\s+(?:AND|OR)\s+$predicate){0,9}";

        $group = "$column(?:\s*,\s*$column){0,4}";

        $sort = "$column(?:\s+(?:ASC|DESC))?";

        $order = "$sort(?:\s*,\s*$sort){0,4}";

        $pattern = "~\ASELECT\s+$selection"
            . "\s+FROM\s+(?<table>$identifier)"
            . "(?:\s+WHERE\s+$where)?"
            . "(?:\s+GROUP\s+BY\s+$group)?"
            . "(?:\s+ORDER\s+BY\s+$order)?"
            . "(?:\s+LIMIT\s+(?<limit>[0-9]{1,4}))?"
            . "\z~i";

        if (!preg_match($pattern, $sql, $matches)) {
            throw new InvalidArgumentException(
                'Query is outside the supported safe SQL grammar.'
            );
        }

        if (!in_array(
            strtolower($matches['table']),
            self::TABLES,
            true
        )) {
            throw new InvalidArgumentException(
                'Table is not permitted.'
            );
        }

        if (
            isset($matches['limit'])
            && (int) $matches['limit'] > 1000
        ) {
            throw new InvalidArgumentException(
                'LIMIT cannot exceed 1000.'
            );
        }

        // Validated literals cannot contain quotes or escapes.
        return preg_replace("~'[^']*'(*SKIP)(*F)|\\s+~", ' ', $sql);
    }
}
