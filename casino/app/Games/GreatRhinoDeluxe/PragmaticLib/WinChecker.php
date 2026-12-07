<?php

namespace VanguardLTE\Games\GreatRhinoDeluxe\PragmaticLib;

class WinChecker
{
    private $paytable;
    private $paylines;
    private $wild;
    private $scatter;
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
        $this->wild = explode('~',$gameSettings['wilds'])[0];
        $this->scatter = explode('~',$gameSettings['scatters'])[0];
    }

    public function getWin($pur, $log, $bet,$slotArea, $bg_mp, $bg_mv){
        if($pur == '2')
          $bet = 0;

        $slotArea = array_chunk($slotArea['SlotArea'], 5);
				$totalWin = 0;
        $winSymbols = [];
        foreach($this->paylines as $index => $payline){
            // fetch symbols which are in win line patterns from slot area
            $line = [];
            $multiple = 1;
            foreach($payline as $key => $value){
                $line[] = $slotArea[$value][$key];
                if($value * count($payline) + $key == $bg_mp)
                  $multiple = $bg_mv;
            }
            // get the number of win symbols in the win line patterns
            $cnt = 1;
            $winSymbol = 0;
            foreach($line as $lineKey => $lineValue){
                if($lineKey == 0){
                    $winSymbol = $lineValue;
                }
                else{
                  if($log && array_key_exists('fs', $log)){
                    if($lineValue != $this->wild && $winSymbol == $this->wild || $lineValue != 3 && $winSymbol == 3)
                        $winSymbol = $lineValue;
                    if($winSymbol != $this->wild && $winSymbol != $lineValue && $lineValue != $this->wild && 
                    $winSymbol != 3 && $winSymbol != $lineValue && $lineValue != 3)
                        break;
                    $cnt ++;
                  }
                  else{
                    if($lineValue != $this->wild && $winSymbol == $this->wild)
                        $winSymbol = $lineValue;
                    if($winSymbol != $this->wild && $winSymbol != $lineValue && $lineValue != $this->wild)
                        break;
                    $cnt ++;
                  }
                }
            }
            // calc the win amount according to the win symbol and number of symbols
            $win = round($this->paytable[$winSymbol][count($this->paytable[$winSymbol]) - $cnt] * $bet * $multiple, 2); // access the paytable element from the end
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

        // return an array with the total payout, the winning symbol, the positions of the winning symbol, the payout for that symbol
        return ['TotalWin' => number_format($totalWin, 2, ".", ""), 'WinLines' => $winSymbols];
		}

}
