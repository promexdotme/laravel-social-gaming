<?php

namespace VanguardLTE\Games\VampiresvsWolves\PragmaticLib;

class DoBonus{
    public static function GreentubeBonusIdent($user, $game, $bank)
    {
        // Compatibility hook for older game handlers.
    }

  public static function doBonus($user, $game, $bet, $lines, $log, $index, $counter, $ind, $bank, $shop, $jpgs){
    newBox:
    $bet = $log['Bet'];
    $lines = $log['l'];
    $time = (int) round(microtime(true) * 1000);
    
    $status = [0, 0];
    $status[$ind] = 1;
    $res = [
      'fsmul=1',
      'bgid=0',
      'fstype='.$log['wins_mask'][$ind],
      'wins=14,8',
      'coef='.$bet,
      'level=1',
      'fsmax='.$log['wins'][$ind],
      'status='.implode(',', $status),
      'fs=1',
      'bgt=30',
      'lifes=0',
      'wins_mask=aph,swf',
      'wp=0',
      'end=1',
      'fsres=0',
      'balance='.$log['Balance'],
      'balance_cash='.$log['Balance'],
      'balance_bonus=0',
      'index='.$index,
      'counter='.$counter,
      'stime='.$time,
      'na=s',
      'sver=5',
    ];
    Log::updateStatus($game->id, $user->id, $log['wins_mask'][$ind], $log['wins'][$ind]);

    return '&'.(implode('&', $res));
  }
}

?>