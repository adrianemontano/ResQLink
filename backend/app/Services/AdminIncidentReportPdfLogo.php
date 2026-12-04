<?php

namespace App\Services;

use RuntimeException;

class AdminIncidentReportPdfLogo
{
    /** @return array{width: int, height: int, color: string, alpha: string} */
    public function imageParts(string $path): array
    {
        $png = file_get_contents($path);
        if ($png === false || substr($png, 0, 8) !== "\x89PNG\r\n\x1a\n") {
            throw new RuntimeException('The ResQLink logo could not be read for PDF export.');
        }

        [$width, $height, $bitDepth, $colorType, $interlace, $compressed] = $this->pngChunks($png);
        if ($bitDepth !== 8 || ! in_array($colorType, [2, 6], true) || $interlace !== 0) {
            throw new RuntimeException('The ResQLink logo uses an unsupported PNG format.');
        }

        $raw = gzuncompress($compressed);
        if ($raw === false) {
            throw new RuntimeException('The ResQLink logo image could not be decoded.');
        }

        $channels = $colorType === 6 ? 4 : 3;
        $rowLength = $width * $channels;
        $previous = array_fill(0, $rowLength, 0);
        $color = '';
        $alpha = '';
        $offset = 0;

        for ($rowIndex = 0; $rowIndex < $height; $rowIndex++) {
            $filter = ord($raw[$offset++]);
            $row = array_values(unpack('C*', substr($raw, $offset, $rowLength)) ?: []);
            $offset += $rowLength;
            for ($index = 0; $index < $rowLength; $index++) {
                $left = $index >= $channels ? $row[$index - $channels] : 0;
                $above = $previous[$index];
                $upperLeft = $index >= $channels ? $previous[$index - $channels] : 0;
                $row[$index] = ($row[$index] + match ($filter) {
                    1 => $left,
                    2 => $above,
                    3 => intdiv($left + $above, 2),
                    4 => $this->paeth($left, $above, $upperLeft),
                    default => 0,
                }) & 255;
            }
            $previous = $row;
            for ($pixel = 0; $pixel < $rowLength; $pixel += $channels) {
                $color .= chr($row[$pixel]).chr($row[$pixel + 1]).chr($row[$pixel + 2]);
                $alpha .= chr($channels === 4 ? $row[$pixel + 3] : 255);
            }
        }

        return [
            'width' => $width,
            'height' => $height,
            'color' => gzcompress($color),
            'alpha' => gzcompress($alpha),
        ];
    }

    /** @return array{int, int, int, int, int, string} */
    private function pngChunks(string $png): array
    {
        $width = $height = $bitDepth = $colorType = $interlace = 0;
        $compressed = '';
        for ($offset = 8, $length = strlen($png); $offset + 12 <= $length;) {
            $chunkLength = unpack('Nlength', substr($png, $offset, 4))['length'];
            $type = substr($png, $offset + 4, 4);
            $data = substr($png, $offset + 8, $chunkLength);
            if ($type === 'IHDR') {
                $header = unpack('Nwidth/Nheight/CbitDepth/CcolorType/Ccompression/Cfilter/Cinterlace', $data);
                $width = $header['width'];
                $height = $header['height'];
                $bitDepth = $header['bitDepth'];
                $colorType = $header['colorType'];
                $interlace = $header['interlace'];
            } elseif ($type === 'IDAT') {
                $compressed .= $data;
            } elseif ($type === 'IEND') {
                break;
            }
            $offset += $chunkLength + 12;
        }

        if ($width < 1 || $height < 1 || $compressed === '') {
            throw new RuntimeException('The ResQLink logo PNG is incomplete.');
        }

        return [$width, $height, $bitDepth, $colorType, $interlace, $compressed];
    }

    private function paeth(int $left, int $above, int $upperLeft): int
    {
        $estimate = $left + $above - $upperLeft;
        $leftDistance = abs($estimate - $left);
        $aboveDistance = abs($estimate - $above);
        $upperLeftDistance = abs($estimate - $upperLeft);

        return $leftDistance <= $aboveDistance && $leftDistance <= $upperLeftDistance
            ? $left
            : ($aboveDistance <= $upperLeftDistance ? $above : $upperLeft);
    }
}
