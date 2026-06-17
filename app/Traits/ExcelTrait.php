<?php

namespace App\Traits;

trait ExcelTrait
{

    public function toNum($data)
    {
        $alphabet = array(
            'a',
            'b',
            'c',
            'd',
            'e',
            'f',
            'g',
            'h',
            'i',
            'j',
            'k',
            'l',
            'm',
            'n',
            'o',
            'p',
            'q',
            'r',
            's',
            't',
            'u',
            'v',
            'w',
            'x',
            'y',
            'z',
            'aa',
            'ab',
            'ac',
            'ad',
            'ae',
            'af',
            'ag',
            'ah',
            'ai',
            'aj',
            'ak',
            'al',
            'am',
            'an',
            'ao',
            'ap',
            'aq',
            'ar',
            'as',
            'at',
            'au',
            'av',
            'aw',
            'ax',
            'ay',
            'az'
        );
        $alpha_flip = array_flip($alphabet);
        $return_value = -1;
        $length = strlen($data);
        for ($i = 0; $i < $length; $i++) {
            $return_value += ($alpha_flip[$data[$i]] + 1) * pow(26, ($length - $i - 1));
        }
        return $return_value;
    }

    public function toAlpha($data)
    {
        $alphabet = array(
            'a',
            'b',
            'c',
            'd',
            'e',
            'f',
            'g',
            'h',
            'i',
            'j',
            'k',
            'l',
            'm',
            'n',
            'o',
            'p',
            'q',
            'r',
            's',
            't',
            'u',
            'v',
            'w',
            'x',
            'y',
            'z',
            'aa',
            'ab',
            'ac',
            'ad',
            'ae',
            'af',
            'ag',
            'ah',
            'ai',
            'aj',
            'ak',
            'al',
            'am',
            'an',
            'ao',
            'ap',
            'aq',
            'ar',
            'as',
            'at',
            'au',
            'av',
            'aw',
            'ax',
            'ay',
            'az',
            'ba',
            'bb',
            'bc',
            'bd',
            'be',
            'bf',
            'bg',
            'bh',
            'bi',
            'bj',
            'bk',
            'bl',
            'bm',
            'bn',
            'bo',
            'bp',
            'bq',
            'br',
            'bs',
            'bt',
            'bu',
            'bv',
            'bw',
            'bx',
            'by',
            'bz'
        );
        $alpha_flip = array_flip($alphabet);
        if ($data <= 25) {
            return $alphabet[$data];
        } elseif ($data > 25) {
            $dividend = ($data + 1);
            $alpha = '';
            $modulo = null;
            while ($dividend > 0) {
                $modulo = ($dividend - 1) % 26;
                $alpha = $alphabet[$modulo] . $alpha;
                $dividend = floor((($dividend - $modulo) / 26));
            }
            return $alpha;
        }
    }

    public function excelColumnRange($lower, $upper)
    {
        ++$upper;
        for ($i = $lower; $i !== $upper; ++$i) {
            yield $i;
        }
    }
}
