<?php

namespace VanguardLTE\Games\SugarRush\PragmaticLib;

class SlotArea
{
    public static function getSlotArea($gameSettings, $reelset, $log)
    {
        $strips = explode('~', $gameSettings['reel_set' . $reelset]);
        $height = (int) $gameSettings['sh'];
        $width = count($strips);
        $cascade = $log && in_array($log['State'], ['Respin', 'FirstRespin'], true);
        $removed = [];
        if ($cascade) {
            foreach ($log['WinLines'] as $win) {
                foreach ($win['Positions'] as $position) {
                    $removed[$position] = true;
                }
            }
        }

        $grid = array_fill(0, $width * $height, null);
        $above = [];
        $below = [];
        foreach ($strips as $column => $strip) {
            $symbols = explode(',', $strip);
            $length = count($symbols);
            $stop = mt_rand(0, $length - 1);
            $survivors = [];
            if ($cascade) {
                for ($row = 0; $row < $height; ++$row) {
                    $position = $row * $width + $column;
                    if (!isset($removed[$position])) {
                        $survivors[] = $log['SlotArea'][$position];
                    }
                }
            }
            $fresh = $height - count($survivors);
            $above[] = $symbols[($stop + $length - 1) % $length];
            for ($row = 0; $row < $height; ++$row) {
                $grid[$row * $width + $column] = $row < $fresh
                    ? $symbols[($stop + $row) % $length]
                    : $survivors[$row - $fresh];
            }
            $below[] = $grid[($height - 1) * $width + $column];
        }

        return ['SlotArea' => $grid, 'SymbolsAfter' => $above, 'SymbolsBelow' => $below];
    }
}
