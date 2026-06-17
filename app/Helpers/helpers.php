<?php
if (!function_exists('check_decimal')) {
    function check_decimal(float $number, int $decimal = 2, bool $force = false): string
    {
        if ($force) {
            $value = number_format($number, $decimal, ',', '.');
        } else {
            if (is_numeric($number) && floor($number) != $number) {
                $countDecimal = countDecimal($number);
                $decimal = $countDecimal > 3 ? $decimal : $countDecimal; // Max decimal = 3
                $value = number_format($number, $decimal, ',', '.');
            } elseif (is_numeric($number)) {
                $value = number_format($number, 0, ',', '.');
            } else {
                $value = $number;
            }
        }
        return $value;
    }
}

if (!function_exists('countDecimal')) {
    function countDecimal(float $number): int
    {
        // Check if number has decimals
        if (strpos((string)$number, '.') !== false) {
            // Taking the decimal part
            $decimalPart = substr((string)$number, strpos((string)$number, '.') + 1);
            // Count the number of decimal places
            return strlen($decimalPart);
        }
        // If there are no decimals
        else {
            return 0;
        }
    }
}

if (!function_exists('number_to_roman')) {
    function number_to_roman(int $number): string
    {
        $map = array('M' => 1000, 'CM' => 900, 'D' => 500, 'CD' => 400, 'C' => 100, 'XC' => 90, 'L' => 50, 'XL' => 40, 'X' => 10, 'IX' => 9, 'V' => 5, 'IV' => 4, 'I' => 1);
        $value = '';
        while ($number > 0) {
            foreach ($map as $roman => $int) {
                if ($number >= $int) {
                    $number -= $int;
                    $value .= $roman;
                    break;
                }
            }
        }
        return $value;
    }
}

if (!function_exists('generate_abbreviation')) {
    function generate_abbreviation(string $text): string
    {
        $stopwords = [" dan", " atau", " di"];
        $text = str_replace($stopwords, "", $text);

        $result = $text;
        if (str_word_count($text) > 1) {
            $words = explode(' ', $text);
            $abbreviation = '';
            foreach ($words as $word) {
                $abbreviation .= substr($word, 0, 1);
            }
            $result = $abbreviation;
        } else {
            if (strlen($text) > 5) {
                $result = substr($text, 0, 5);
            }
        }

        return strtoupper($result);
    }
}


if (!function_exists('mapOperator')) {
    function mapOperator(string $value): string
    {
        $operatorMap = [
            'contains' => 'LIKE',
            'equals' => '=',
        ];
        return $operatorMap[$value] ?? '=';
    }
}
