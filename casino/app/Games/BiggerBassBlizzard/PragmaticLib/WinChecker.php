<?php

namespace VanguardLTE\Games\BiggerBassBlizzard\PragmaticLib;

class WinChecker
{
    private $paytable;
    private $paylines;
    public function __construct($gameSettings){
        $paytable = explode(';', $gameSettings['paytable']);
        $paylines = explode(';', $gameSettings['payline']);

        $this->paytable = [];
        foreach ($paytable as $item) {
            $this->paytable[] = explode(',', $item);
        }

        $this->paylines = [];
        foreach($paylines as $payline){
            $this->paylines[] = explode(',', $payline);
        }
    }

    public function getWin($pur, $log, $bet,$slotArea){
        $multi = 1;
        if($log && array_key_exists('prg', $log))
            $multi = explode(',', $log['prg'])[1] + 1;
        if($multi > 3)
            $multi = 10;
            $mo[] = 10;
        $mo = $slotArea['mo'];
        $mo_t = $slotArea['mo_t'];
        $mo_wpos = [];
        if(array_key_exists('mo_wpos', $slotArea))
          $mo_wpos = $slotArea['mo_wpos'];

        $slotArea = array_chunk($slotArea['SlotArea'], 5);
				$totalWin = 0;
        $winSymbols = [];
        foreach($this->paylines as $index => $payline){
            // fetch symbols which are in win line patterns from slot area
            $line = [];
            foreach($payline as $key => $value){
                $line[] = $slotArea[$value][$key];
            }
            // get the number of win symbols in the win line patterns
            $cnt = 1;
            $winSymbol = 0;
            foreach($line as $lineKey => $lineValue){
                if($lineKey == 0){
                    $winSymbol = $lineValue;
                }
                else{
                    if($lineValue != 2 && $winSymbol == 2)
                        $winSymbol = $lineValue;
                    if($winSymbol != 2 && $winSymbol != $lineValue && $lineValue != 2)
                        break;
                    $cnt ++;
                }
            }
            // calc the win amount according to the win symbol and number of symbols
            $win = round($this->paytable[$winSymbol][count($this->paytable[$winSymbol]) - $cnt] * $bet, 2); // access the paytable element from the end
						if($winSymbol == 7 && $cnt == 5){
              $win = 0;
              foreach($line as $pos)
                $win += $mo[$pos] * $bet;
            }
            // if the line is a win line then put the positions and win amount to an array
            if ($win > 0){
                $winPositions = [];
                foreach($line as $col => $lineValue){
                    if($col < $cnt)
                        $winPositions[] = $payline[$col] * 5 + $col;
                }
                $winSymbols[] = ['WinSymbol' => $winSymbol, 'CountSymbols' => $cnt, 'Pay' => number_format($win, 2, ".", ""), 'Positions' => $winPositions, 'l' => $index];
                $totalWin += $win;
            }
          }
          
        // Calculate mo_tw
        $i = 0;
        $mma = 0;
        $mo_tv = 0;
        while($i < 20){
          if(array_key_exists($i, array_count_values($mo_wpos)))
            $mma += $multi;
          if($mo_t[$i] == 'v')
            $mo_tv += $mo[$i];
          $i ++;
        }
        $totalWin += $mma * $mo_tv * $bet;

        // return an array with the total payout, the winning symbol, the positions of the winning symbol, the payout for that symbol
        if($mma * $mo_tv > 0)
          return ['TotalWin' => number_format($totalWin, 2, ".", ""), 'WinLines' => $winSymbols, 'mo_tv' => $mo_tv, 'mo_tw' => $mma * $mo_tv * $bet, 'mo' => $mo];
        else return ['TotalWin' => number_format($totalWin, 2, ".", ""), 'WinLines' => $winSymbols];
		}

}
