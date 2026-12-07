<?php

namespace VanguardLTE\Games\LadyGodiva\PragmaticLib;

class DoBonus{
    public static function GreentubeBonusIdent($user, $game, $bank)
    {
        // Compatibility hook for older game handlers.
    }

  public static function doBonus($user, $game, $bet, $lines, $log, $index, $counter, $ind, $bank, $shop, $jpgs){
    $bet = $log['Bet'];
    $lines = $log['l'];
    $fsmax = $log['fs_opt'][$ind][0];
    $fsmul = $log['fs_opt'][$ind][1];
    $time = (int) round(microtime(true) * 1000);
    
    $res = [
      'balance='.$log['Balance'],
      'balance_cash='.$log['Balance'],
      'balance_bonus=0',
      'index='.$index,
      'counter='.$counter,
      'stime='.$time,
      'na=s',
      'sver=5',
      'fsmul='.$fsmul,
      'fsmax='.$fsmax,
      'fswin=0',
      'fs=1',
      'fsres=0'
    ];
    Log::updateStatus($game->id, $user->id, $fsmax, $fsmul);

    return '&'.(implode('&', $res));
  }
}

?>