<?php

namespace App\Services;

class LicenseService
{
    private const MAX_SERIAL = 12;

    public function generate(string $serialRaw, string $macRaw): array
    {
        $serial = strtoupper(trim($serialRaw));

        if ($serial === '') {
            return ['ok' => false, 'hata' => 'Seri numarası boş olamaz.'];
        }

        if (strlen($serial) > self::MAX_SERIAL) {
            return ['ok' => false, 'hata' => 'Seri numarası en fazla ' . self::MAX_SERIAL . ' karakter olabilir.'];
        }

        $macSonuc = $this->normalizeMac($macRaw);
        if (!$macSonuc['ok']) {
            return $macSonuc;
        }

        $macInteger = $this->macLast3ToInteger($macSonuc['parts']);
        $licenseSeed = $serial . (string) $macInteger;
        $registers = $this->packSerialToRegisters($serial);

        $movLines = array_map(fn($r) => $r['ispSoft'], $registers);

        return [
            'ok' => true,
            'serial' => $serial,
            'mac' => $macSonuc['mac'],
            'macInteger' => $macInteger,
            'licenseSeed' => $licenseSeed,
            'registers' => $registers,
            'movText' => implode("\n", $movLines),
        ];
    }

    private function normalizeMac(string $mac): array
    {
        $value = str_replace('-', ':', strtoupper(trim($mac)));
        $parts = array_values(array_filter(explode(':', $value), fn($p) => $p !== ''));

        if (count($parts) !== 6) {
            return ['ok' => false, 'hata' => 'MAC adresi 6 oktet olmalıdır. Örn: 11:22:33:44:55:66'];
        }

        foreach ($parts as $part) {
            if (!preg_match('/^[0-9A-F]{2}$/', $part)) {
                return ['ok' => false, 'hata' => 'Geçersiz MAC okteti: ' . $part];
            }
        }

        return [
            'ok' => true,
            'mac' => implode(':', $parts),
            'parts' => $parts,
        ];
    }

    private function macLast3ToInteger(array $parts): int
    {
        $hexJoin = $parts[3] . $parts[4] . $parts[5];
        return (int) hexdec($hexJoin);
    }

    private function packSerialToRegisters(string $serial): array
    {
        $padded = str_pad($serial, self::MAX_SERIAL, ' ', STR_PAD_RIGHT);
        $rows = [];

        for ($i = 0; $i < self::MAX_SERIAL; $i += 2) {
            $c1 = $padded[$i];
            $c2 = $padded[$i + 1];
            $value = (ord($c1) << 8) | ord($c2);
            $address = 5 + intdiv($i, 2);
            $pair = ($c1 === ' ' && $c2 === ' ') ? '(boşluk)' : ($c1 . $c2);

            $rows[] = [
                'address' => 'D' . $address,
                'chars' => $pair,
                'decimal' => $value,
                'hex' => '0x' . str_pad(strtoupper(dechex($value)), 4, '0', STR_PAD_LEFT),
                'ispSoft' => 'MOV K' . $value . ' D' . $address,
            ];
        }

        return $rows;
    }
}
