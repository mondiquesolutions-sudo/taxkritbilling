<?php

namespace App\Helpers;

class IndianCurrencyHelper
{
    /**
     * Convert float amount into standard Indian Rupee words (e.g. "Rupees Seventeen Thousand Seven Hundred Only")
     */
    public static function formatWords(float $amount): string
    {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            return 'Zero Rupees Only';
        }

        $crores   = floor($amount / 10000000);
        $amount  -= $crores * 10000000;
        $lakhs    = floor($amount / 100000);
        $amount  -= $lakhs * 100000;
        $thousands = floor($amount / 1000);
        $amount  -= $thousands * 1000;
        $hundreds = floor($amount / 100);
        $amount  -= $hundreds * 100;
        $tens     = floor($amount);
        $paise    = round(($amount - $tens) * 100);

        $words = [];

        if ($crores > 0) {
            $words[] = self::twoDigitsToWords($crores) . ' Crore';
        }
        if ($lakhs > 0) {
            $words[] = self::twoDigitsToWords($lakhs) . ' Lakh';
        }
        if ($thousands > 0) {
            $words[] = self::twoDigitsToWords($thousands) . ' Thousand';
        }
        if ($hundreds > 0) {
            $words[] = self::twoDigitsToWords($hundreds) . ' Hundred';
        }
        if ($tens > 0) {
            $words[] = self::twoDigitsToWords($tens);
        }

        $res = 'Rupees ' . implode(' ', $words);
        if ($paise > 0) {
            $res .= ' and ' . self::twoDigitsToWords($paise) . ' Paise';
        }

        return trim($res) . ' Only';
    }

    private static function twoDigitsToWords(int $num): string
    {
        $units = [
            0 => '', 1 => 'One', 2 => 'Two', 3 => 'Three', 4 => 'Four',
            5 => 'Five', 6 => 'Six', 7 => 'Seven', 8 => 'Eight', 9 => 'Nine',
            10 => 'Ten', 11 => 'Eleven', 12 => 'Twelve', 13 => 'Thirteen',
            14 => 'Fourteen', 15 => 'Fifteen', 16 => 'Sixteen', 17 => 'Seventeen',
            18 => 'Eighteen', 19 => 'Nineteen'
        ];
        $tens = [
            2 => 'Twenty', 3 => 'Thirty', 4 => 'Forty', 5 => 'Fifty',
            6 => 'Sixty', 7 => 'Seventy', 8 => 'Eighty', 9 => 'Ninety'
        ];

        if ($num < 20) {
            return $units[$num] ?? '';
        }

        $ten = floor($num / 10);
        $rem = $num % 10;
        return trim(($tens[$ten] ?? '') . ($rem > 0 ? ' ' . $units[$rem] : ''));
    }
}
