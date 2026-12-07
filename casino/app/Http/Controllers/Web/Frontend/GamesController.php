<?php
namespace VanguardLTE\Http\Controllers\Web\Frontend {
    include_once(base_path() . '/app/ShopCore.php');
    include_once(base_path() . '/app/ShopGame.php');
    class GamesController extends \VanguardLTE\Http\Controllers\Controller
    {
        public function index(\Illuminate\Http\Request $request, $category1 = '', $category2 = '')
        {
            if ($category1 === 'cedar_cards' && $category2 === '') {
                return redirect()->route('frontend.game.list.category', ['category1' => 'cedar_games']);
            }
            if (\Illuminate\Support\Facades\Auth::check() && !auth()->user()->hasRole('user')) {
                // Admins now use liteback; keep them here.
            }
            if (!\Illuminate\Support\Facades\Auth::check() && false) {
                return redirect()->route('frontend.auth.login');
            }
            $categories = [];
            $game_ids = [];
            $cat1 = false;
            $is_game_page = true;
            $title = trans('app.games');
            $body = '';
            $keywords = '';
            $description = '';
            $shop_id = (\Illuminate\Support\Facades\Auth::check() ? auth()->user()->shop_id : 1);
            $shop = \VanguardLTE\Shop::find($shop_id);
            $games = \VanguardLTE\Game::where([
                'view' => 1,
                'shop_id' => $shop_id
            ]);
            $frontend = 'Minimal';
            if (empty($category1)) {
                $category1 = 'hot';
            }
            if ($category1 != '') {
                $cat1 = \VanguardLTE\Category::where(['href' => $category1])->first();
                if (
                    !$cat1 && !in_array($category1, [
                        'all',
                        'my_games',
                        'new',
                        'hot'
                    ])
                ) {
                    abort(404);
                }
                if ($category2 != '') {
                    $cat2 = \VanguardLTE\Category::where([
                        'href' => $category2,
                        'parent' => $cat1->id
                    ])->first();
                    if (!$cat2) {
                        abort(404);
                    }
                    $categories[] = $cat2->id;
                } else if (
                    in_array($category1, [
                        'all',
                        'my_games',
                        'new',
                        'hot'
                    ])
                ) {
                    $categories = \VanguardLTE\Category::where(['parent' => 0])->pluck('id')->toArray();
                } else {
                    $categories = \VanguardLTE\Category::where(['parent' => $cat1->id])->pluck('id')->toArray();
                    $categories[] = $cat1->id;
                }
                if ($category1 === 'cedar_games' && $category2 === '') {
                    $categories = \VanguardLTE\Category::whereIn('href', ['cedar_games', 'cedar_cards'])->pluck('id')->toArray();
                }
                if ($frontend == 'Amatic') {
                    $Amatic = \VanguardLTE\Category::where(['title' => 'Amatic'])->first();
                    if ($Amatic) {
                        $categories = \VanguardLTE\Category::where(['parent' => $Amatic->id])->pluck('id')->toArray();
                        $categories[] = $Amatic->id;
                    }
                }
                if ($frontend == 'NetEnt') {
                    $Amatic = \VanguardLTE\Category::where(['title' => 'NetEnt'])->first();
                    if ($Amatic) {
                        $categories = \VanguardLTE\Category::where(['parent' => $Amatic->id])->pluck('id')->toArray();
                        $categories[] = $Amatic->id;
                    }
                }
                if (count($categories) > 0) {
                    $games = $games->whereRaw('original_id IN (SELECT game_id FROM `w_game_categories` WHERE category_id IN(' . implode(',', $categories) . '))');
                    if ($category1 == 'my_games') {
                        $my_games = \VanguardLTE\Lib\GetHotNewMyGames::get_my_games();
                        if (count($my_games)) {
                            $games = $games->whereIn('id', $my_games);
                        } else {
                            $games = $games->where('id', 0);
                        }
                    }
                    if ($category1 == 'new') {
                        $new_games = \VanguardLTE\Lib\GetHotNewMyGames::get_new_games();
                        if (count($new_games)) {
                            $games = $games->whereIn('id', $new_games);
                        } else {
                            $games = $games->where('id', 0);
                        }
                    }
                    if ($category1 == 'hot') {
                        $hot_games = \VanguardLTE\Lib\GetHotNewMyGames::get_hot_games();
                        if (count($hot_games)) {
                            $games = $games->whereIn('id', $hot_games);
                        } else {
                            $games = $games->where('id', 0);
                        }
                    }
                } else {
                    $games = $games->where('id', 0);
                }
            }
            $detect = new \Detection\MobileDetect();
            $devices = [];
            if ($detect->isMobile() || $detect->isTablet()) {
                $games = $games->whereIn('device', [
                    0,
                    2
                ]);
                $devices = [
                    0,
                    2
                ];
            } else {
                $games = $games->whereIn('device', [
                    1,
                    2
                ]);
                $devices = [
                    1,
                    2
                ];
            }
            if ($shop) {
                switch ($shop->orderby) {
                    case 'AZ':
                        $games = $games->orderBy('name', 'ASC');
                        break;
                    case 'Rand':
                        $games = $games->inRandomOrder();
                        break;
                    case 'RTP':
                        $games = $games->orderBy(\DB::raw('CASE WHEN(stat_in > 0) THEN(stat_out*100)/stat_in ELSE 0 END '), 'DESC');
                        break;
                    case 'Count':
                        $games = $games->orderBy('bids', 'DESC');
                        break;
                    case 'Date':
                        $games = $games->orderBy('created_at', 'DESC');
                        break;
                }
            }
            $games = $games->get();
            $jpgs = \VanguardLTE\JPG::where('shop_id', $shop_id)->get();
            $jpgSum = \VanguardLTE\JPG::where('shop_id', $shop_id)->sum('balance');
            $categories = false;
            $currentSliderNum = -1;
            if ($games) {
                $cat_ids = \VanguardLTE\GameCategory::whereIn('game_id', \VanguardLTE\Game::where([
                    'view' => 1,
                    'shop_id' => $shop_id
                ])->pluck('original_id'))->groupBy('category_id')->pluck('category_id');
                if (count($cat_ids)) {
                    $categories = \VanguardLTE\Category::whereIn('id', $cat_ids)->orderBy('position', 'ASC')->get();
                    if ($category1 != '') {
                        foreach ($categories as $index => $cat) {
                            if ($cat->href == $category1) {
                                $currentSliderNum = $cat->href;
                                break;
                            }
                        }
                    }
                }
            }
            if (settings('use_all_categories') && $category1 == 'all') {
                $currentSliderNum = 'all';
            }
            if (settings('use_my_games') && $category1 == 'my_games' && \VanguardLTE\Lib\GetHotNewMyGames::get_my_games(true)) {
                $currentSliderNum = 'my_games';
            }
            if (settings('use_new_categories') && $category1 == 'new' && \VanguardLTE\Lib\GetHotNewMyGames::get_new_games(true)) {
                $currentSliderNum = 'new';
            }
            if (settings('use_hot_categories') && $category1 == 'hot' && \VanguardLTE\Lib\GetHotNewMyGames::get_hot_games(true)) {
                $currentSliderNum = 'hot';
            }
            $tournament = null;
            $gamestat = array();
            $depositlist = array();
            if (isset(auth()->user()->id)) {
                $gamestat = \VanguardLTE\StatGame::where('user_id', auth()->user()->id)->orderByDesc('date_time')->limit(50)->get();
                $depositlist = \VanguardLTE\Payment::where('user_id', auth()->user()->id)->orderByDesc('id')->limit(50)->get();
            }

            return view('frontend.' . $frontend . '.games.list', compact('games', 'category1', 'cat1', 'categories', 'currentSliderNum', 'title', 'body', 'keywords', 'description', 'jpgs', 'shop', 'devices', 'tournament', 'is_game_page', 'jpgSum', 'gamestat', 'depositlist'));
        }
        public function balanceAdd(\Illuminate\Http\Request $request)
        {
            $shop_id = auth()->user()->shop_id;
            $shop = \VanguardLTE\Shop::find($shop_id);
            $category1 = '';
            $categories = false;
            $currentSliderNum = -1;
            $games = \VanguardLTE\Game::where([
                'view' => 1,
                'shop_id' => $shop_id
            ]);
            $jpgs = \VanguardLTE\JPG::where('shop_id', $shop_id)->get();
            if ($games) {
                $cat_ids = \VanguardLTE\GameCategory::whereIn('game_id', \VanguardLTE\Game::where([
                    'view' => 1,
                    'shop_id' => $shop_id
                ])->pluck('original_id'))->groupBy('category_id')->pluck('category_id');
                if (count($cat_ids)) {
                    $categories = \VanguardLTE\Category::whereIn('id', $cat_ids)->orderBy('position', 'ASC')->get();
                    if ($category1 != '') {
                        foreach ($categories as $index => $cat) {
                            if ($cat->href == $category1) {
                                $currentSliderNum = $cat->href;
                                break;
                            }
                        }
                    }
                }
            }
            $frontend = 'Minimal';
            // $frontend = settings('frontend');
            // if ($shop_id && $shop) {
            //     $frontend = $shop->frontend;
            // }
            if (!$request->summ) {
                $error = __('app.sum_is_empty');
                if ($redirect = $this->check_redirect($request, '', $error)) {
                    return $redirect;
                }
            }
            $amount = str_replace(',', '.', trim($request->summ));
            $amount = number_format(floatval($amount), 2, '.', '');
            if ($amount < settings('minimum_payment_amount')) {
                $error = __('app.minimum_payment_amount') . ' ' . settings('minimum_payment_amount') . ' ' . $shop->currency;
                if ($redirect = $this->check_redirect($request, '', $error)) {
                    return $redirect;
                }
            }
            if (settings('maximum_payment_amount') < $amount) {
                $error = __('app.maximum_payment_amount') . ' ' . settings('maximum_payment_amount') . ' ' . $shop->currency;
                if ($redirect = $this->check_redirect($request, '', $error)) {
                    return $redirect;
                }
            }
            if ($shop->balance < $amount) {
                $error = trans('app.not_enough_money_in_the_shop', [
                    'name' => $shop->name,
                    'balance' => $shop->balance
                ]);
                if ($redirect = $this->check_redirect($request, '', $error)) {
                    return $redirect;
                }
            }
            if (strripos($request->system, 'interkassa') !== false) {
                if (!settings('payment_interkassa')) {
                    $error = trans('app.system_is_not_available');
                    if ($redirect = $this->check_redirect($request, '', $error)) {
                        return $redirect;
                    }
                }
                if (!\VanguardLTE\Lib\Setting::is_available('interkassa', auth()->user()->shop_id)) {
                    $error = trans('app.something_went_wrong');
                    if ($redirect = $this->check_redirect($request, '', $error)) {
                        return $redirect;
                    }
                }
                $payment = \VanguardLTE\Payment::create([
                    'user_id' => auth()->user()->id,
                    'sum' => $amount,
                    'currency' => auth()->user()->shop->currency,
                    'system' => 'interkassa',
                    'shop_id' => auth()->user()->shop_id
                ]);
                $form = \VanguardLTE\Lib\Interkassa::get_form(auth()->user()->id, auth()->user()->shop_id, $payment->id, $amount, $request->system);
                if (isset($form['success'])) {
                    $data = $form['form'];
                    if (is_array($data)) {
                        $data['fields'] = $data['parameters'];
                        unset($data['parameters']);
                    }
                    return view('frontend.' . $frontend . '.payment_form', compact('currentSliderNum', 'data', 'category1', 'categories', 'jpgs'));
                }
                $error = trans('app.something_went_wrong');
                if ($redirect = $this->check_redirect($request, '', $error)) {
                    return $redirect;
                }
            }
            if ($request->system == 'coinbase') {
                if (!settings('payment_coinbase')) {
                    $error = trans('app.system_is_not_available');
                    if ($redirect = $this->check_redirect($request, '', $error)) {
                        return $redirect;
                    }
                }
                if (!\VanguardLTE\Lib\Setting::is_available('coinbase', auth()->user()->shop_id)) {
                    $error = trans('app.something_went_wrong');
                    if ($redirect = $this->check_redirect($request, '', $error)) {
                        return $redirect;
                    }
                }
                $payment = \VanguardLTE\Payment::create([
                    'user_id' => auth()->user()->id,
                    'sum' => $amount,
                    'currency' => auth()->user()->shop->currency,
                    'system' => 'coinbase',
                    'shop_id' => auth()->user()->shop_id
                ]);
                $response = \Illuminate\Support\Facades\Http::withHeaders([
                    'X-CC-Api-Key' => \VanguardLTE\Lib\Setting::get_value('coinbase', 'api_key', auth()->user()->shop_id),
                    'X-CC-Version' => '2018-03-22'
                ])->post('https://api.commerce.coinbase.com/charges', [
                            'name' => 'Payment ID #' . $payment->id,
                            'description' => 'Account replenishment for a client #' . auth()->user()->id,
                            'local_price' => [
                                'amount' => $amount,
                                'currency' => auth()->user()->shop->currency
                            ],
                            'pricing_type' => 'fixed_price',
                            'metadata' => ['payment_id' => $payment->id]
                        ]);
                if (isset($response['data']['hosted_url'])) {
                    return redirect()->to($response['data']['hosted_url']);
                } else {
                    $error = trans('app.something_went_wrong');
                    if ($redirect = $this->check_redirect($request, '', $error)) {
                        return $redirect;
                    }
                }
            }
            if ($request->system == 'btcpayserver') {
                if (!settings('payment_btcpayserver')) {
                    $error = trans('app.system_is_not_available');
                    if ($redirect = $this->check_redirect($request, '', $error)) {
                        return $redirect;
                    }
                }
                if (!\VanguardLTE\Lib\Setting::is_available('btcpayserver', auth()->user()->shop_id)) {
                    $error = trans('app.something_went_wrong');
                    if ($redirect = $this->check_redirect($request, '', $error)) {
                        return $redirect;
                    }
                }
                $payment = \VanguardLTE\Payment::create([
                    'user_id' => auth()->user()->id,
                    'sum' => $amount,
                    'currency' => auth()->user()->shop->currency,
                    'system' => 'btcpayserver',
                    'shop_id' => auth()->user()->shop_id
                ]);

                $data = [
                    'method' => 'POST',
                    'action' => \VanguardLTE\Lib\Setting::get_value('btcpayserver', 'server', auth()->user()->shop_id) . '/api/v1/invoices',
                    'charset' => 'UTF-8',
                    'fields' => [
                        'storeId' => \VanguardLTE\Lib\Setting::get_value('btcpayserver', 'store_id', auth()->user()->shop_id),
                        'orderId' => $payment->id,
                        'price' => $amount,
                        'currency' => auth()->user()->shop->currency,
                        'checkoutDesc' => 'Account replenishment for a client #' . auth()->user()->id,
                        'serverIpn' => route('payment.btcpayserver.result'),
                        'browserRedirect' => route('payment.btcpayserver.redirect')
                    ]
                ];
                return view('frontend.' . $frontend . '.payment_form', compact('currentSliderNum', 'data', 'category1', 'categories', 'jpgs'));
            }
            $error = trans('app.something_went_wrong');
            if ($redirect = $this->check_redirect($request, '', $error)) {
                return $redirect;
            }
        }
        public function check_redirect(\Illuminate\Http\Request $request, $category1, $error = '')
        {
            $shop_id = (\Illuminate\Support\Facades\Auth::check() ? auth()->user()->shop_id : 0);
            if ($category1 == '') {
                if ($currentCategory = $request->cookie('currentCategory' . (\Illuminate\Support\Facades\Auth::check() ? auth()->user()->id : 0))) {
                    $category = \VanguardLTE\Category::where(['href' => $currentCategory])->first();
                    if ($category) {
                        $category1 = $category->href;
                        return $this->do_redirect($request, [
                            'category1' => $category1,
                            'page' => $request->cookie('currentPage')
                        ], $error);
                    }
                }
                if (settings('use_my_games') && \VanguardLTE\Lib\GetHotNewMyGames::get_my_games(true)) {
                    return $this->do_redirect($request, [
                        'category1' => 'my_games',
                        'page' => $request->cookie('currentPage')
                    ], $error);
                }
                if (settings('use_new_categories') && \VanguardLTE\Lib\GetHotNewMyGames::get_new_games(true)) {
                    return $this->do_redirect($request, [
                        'category1' => 'new',
                        'page' => $request->cookie('currentPage')
                    ], $error);
                }
                if (settings('use_hot_categories') && \VanguardLTE\Lib\GetHotNewMyGames::get_hot_games(true)) {
                    return $this->do_redirect($request, [
                        'category1' => 'hot',
                        'page' => $request->cookie('currentPage')
                    ], $error);
                }
                if (settings('use_all_categories')) {
                    return $this->do_redirect($request, [
                        'category1' => 'all',
                        'page' => $request->cookie('currentPage')
                    ], $error);
                }
                $games = \VanguardLTE\Game::where([
                    'view' => 1,
                    'shop_id' => $shop_id
                ]);
                $detect = new \Detection\MobileDetect();
                if ($detect->isMobile() || $detect->isTablet()) {
                    $games = $games->whereIn('device', [
                        0,
                        2
                    ]);
                } else {
                    $games = $games->whereIn('device', [
                        1,
                        2
                    ]);
                }
                $games = $games->get();
                if ($games) {
                    $cat_ids = \VanguardLTE\GameCategory::whereIn('game_id', \VanguardLTE\Game::where([
                        'view' => 1,
                        'shop_id' => $shop_id
                    ])->pluck('original_id'))->groupBy('category_id')->pluck('category_id');
                    if (count($cat_ids)) {
                        $categories = \VanguardLTE\Category::whereIn('id', $cat_ids)->orderBy('position', 'ASC')->first();
                        if ($categories) {
                            $category1 = $categories->href;
                            return $this->do_redirect($request, ['category1' => $category1], $error);
                        }
                    }
                }
            }
            return false;
        }
        public function do_redirect(\Illuminate\Http\Request $request, $option, $error)
        {
            $errors = session()->get('errors');
            if ($errors) {
                $errors = json_decode($errors);
            }
            if ($errors) {
                return redirect()->route('frontend.game.list.category', $option)->withErrors($errors);
            }
            if ($error) {
                return redirect()->route('frontend.game.list.category', $option)->withErrors($error);
            }
            $modal = session()->get('modal', false);
            $success = session()->get('success', false);

            $cache = array();
            if ($modal) {
                $cache['modal'] = $modal;
            }
            if ($success) {
                $cache['success'] = $success;
            }

            return redirect()->route('frontend.game.list.category', $option)->with($cache);
        }
        public function setpage(\Illuminate\Http\Request $request)
        {
            $cookie = cookie('currentPage', $request->page, 2678400);
            return response()->json([
                'success' => true,
                'page' => $request->page
            ])->cookie($cookie);
        }
        public function search_json(\Illuminate\Http\Request $request)
        {
            if (!\Illuminate\Support\Facades\Auth::check()) {
                return response()->json([
                    'fail' => true,
                    'text' => __('app.no_permission')
                ]);
            }
            if (!auth()->user()->hasRole('user')) {
                return response()->json([
                    'fail' => true,
                    'text' => __('app.no_permission')
                ]);
            }
            $shop = \VanguardLTE\Shop::find(auth()->user()->shop_id);
            if (!$shop) {
                return response()->json([
                    'fail' => true,
                    'text' => __('app.no_permission')
                ]);
            }
            $category1 = (isset($request->category1) ? $request->category1 : '');
            $query = (isset($request->q) ? $request->q : '');
            if (isset($request->search_all_db) && $query != '') {
                $category1 = '';
            }
            $games = \VanguardLTE\Game::where([
                'view' => 1,
                'shop_id' => $shop->id
            ]);
            $games = $games->where(function ($q) use ($query) {
                $q->where('name', 'like', '%' . $query . '%')->orWhere('title', 'like', '%' . $query . '%');
            });
            if ($category1 != '') {
                if (
                    in_array($category1, [
                        'all',
                        'my_games',
                        'new',
                        'hot'
                    ])
                ) {
                    $categories = \VanguardLTE\Category::where(['parent' => 0])->pluck('id')->toArray();
                } else {
                    $cat1 = \VanguardLTE\Category::where(['href' => $category1])->first();
                    if (!$cat1) {
                        return response()->json([
                            'fail' => true,
                            'text' => __('app.no_results')
                        ]);
                    }
                    $categories = \VanguardLTE\Category::where(['parent' => $cat1->id])->pluck('id')->toArray();
                    $categories[] = $cat1->id;
                }
                if (count($categories)) {
                    $games = $games->whereRaw('original_id IN (SELECT game_id FROM `w_game_categories` WHERE category_id IN(' . implode(',', $categories) . '))');
                    if ($category1 == 'my_games') {
                        $my_games = \VanguardLTE\Lib\GetHotNewMyGames::get_my_games();
                        if (count($my_games)) {
                            $games = $games->whereIn('id', $my_games);
                        } else {
                            $games = $games->where('id', 0);
                        }
                    }
                    if ($category1 == 'new') {
                        $new_games = \VanguardLTE\Lib\GetHotNewMyGames::get_new_games();
                        if (count($new_games)) {
                            $games = $games->whereIn('id', $new_games);
                        } else {
                            $games = $games->where('id', 0);
                        }
                    }
                    if ($category1 == 'hot') {
                        $hot_games = \VanguardLTE\Lib\GetHotNewMyGames::get_hot_games();
                        if (count($hot_games)) {
                            $games = $games->whereIn('id', $hot_games);
                        } else {
                            $games = $games->where('id', 0);
                        }
                    }
                } else {
                    $games = $games->where('id', 0);
                }
            }
            $detect = new \Detection\MobileDetect();
            if ($detect->isMobile() || $detect->isTablet()) {
                $games = $games->whereIn('device', [
                    0,
                    2
                ]);
            } else {
                $games = $games->whereIn('device', [
                    1,
                    2
                ]);
            }
            switch ($shop->orderby) {
                case 'AZ':
                    $games = $games->orderBy('name', 'ASC');
                    break;
                case 'Rand':
                    $games = $games->inRandomOrder();
                    break;
                case 'RTP':
                    $games = $games->orderBy(\DB::raw('CASE WHEN(stat_in > 0) THEN(stat_out*100)/stat_in ELSE 0 END '), 'DESC');
                    break;
                case 'Count':
                    $games = $games->orderBy('bids', 'DESC');
                    break;
                case 'Date':
                    $games = $games->orderBy('created_at', 'DESC');
                    break;
            }
            $games = $games->get();
            $returns = [];
            if (count($games)) {
                foreach ($games as $game) {
                    $array = [
                        'name' => $game->name,
                        'title' => $game->title,
                        'is_new' => $game->is_new(),
                        'is_hot' => $game->is_hot(),
                        'label' => mb_strtoupper($game->label),
                        'icon' => ($game->name ? '/frontend/' . $shop->frontend . '/ico/' . $game->name . '.jpg' : ''),
                        'link' => route('frontend.game.go', $game->name),
                        'tournaments' => false
                    ];
                    if ($game->jackpot) {
                        $array['jackpot'] = [
                            'balance' => number_format($game->jackpot->balance, 2, '.', ''),
                            'currency' => $shop->currency
                        ];
                    }
                    $returns[] = $array;
                }
            }
            return response()->json([
                'success' => true,
                'data' => $returns
            ]);
        }
        public function search(\Illuminate\Http\Request $request)
        {
            if (\Illuminate\Support\Facades\Auth::check() && !auth()->user()->hasRole('user')) {
                // keep admins/managers on frontend; legacy backend removed
            }
            if (!\Illuminate\Support\Facades\Auth::check()) {
                // Comment for visitor search @SeachUpdate_v0.1
                // return redirect()->route('frontend.auth.login');
            }
            $categories = [];
            $shop_id = (\Illuminate\Support\Facades\Auth::check() ? auth()->user()->shop_id : 0);
            $shop = \VanguardLTE\Shop::find($shop_id);
            $category1 = (isset($request->category1) ? $request->category1 : '');
            $category2 = (isset($request->category2) ? $request->category2 : '');
            $query = (isset($request->q) ? $request->q : '');
            if ($query != '') {
                $category1 = '';
            }
            $games = \VanguardLTE\Game::where([
                'view' => 1,
                'shop_id' => $shop_id
            ]);
            $games = $games->where(function ($q) use ($query) {
                $q->where('name', 'like', '%' . $query . '%')->orWhere('title', 'like', '%' . $query . '%');
            });
            $frontend = settings('frontend');
            if ($shop_id && $shop) {
                $frontend = $shop->frontend;
            }
            if ($redirect = $this->check_redirect($request, $category1)) {
            }
            if (\Illuminate\Support\Facades\Auth::check()) // Check user auth @SeachUpdate_v0.1
            {
                \Illuminate\Support\Facades\Cookie::queue('currentCategory' . auth()->user()->id, $category1, 2678400);
            }
            if ($category1 != '') {
                $cat1 = \VanguardLTE\Category::where(['href' => $category1])->first();
                if (
                    !$cat1 && !in_array($category1, [
                        'all',
                        'my_games',
                        'new',
                        'hot'
                    ])
                ) {
                    abort(404);
                }
                if ($category2 != '') {
                    $cat2 = \VanguardLTE\Category::where([
                        'href' => $category2,
                        'parent' => $cat1->id
                    ])->first();
                    if (!$cat2) {
                        abort(404);
                    }
                    $categories[] = $cat2->id;
                } else if (
                    in_array($category1, [
                        'all',
                        'my_games',
                        'new',
                        'hot'
                    ])
                ) {
                    $categories = \VanguardLTE\Category::where(['parent' => 0])->pluck('id')->toArray();
                } else {
                    $categories = \VanguardLTE\Category::where(['parent' => $cat1->id])->pluck('id')->toArray();
                    $categories[] = $cat1->id;
                }
                if ($frontend == 'Amatic') {
                    $Amatic = \VanguardLTE\Category::where(['title' => 'Amatic'])->first();
                    if ($Amatic) {
                        $categories = \VanguardLTE\Category::where(['parent' => $Amatic->id])->pluck('id')->toArray();
                        $categories[] = $Amatic->id;
                    }
                }
                if ($frontend == 'NetEnt') {
                    $Amatic = \VanguardLTE\Category::where(['title' => 'NetEnt'])->first();
                    if ($Amatic) {
                        $categories = \VanguardLTE\Category::where(['parent' => $Amatic->id])->pluck('id')->toArray();
                        $categories[] = $Amatic->id;
                    }
                }
                if (count($categories) > 0) {
                    $games = $games->whereRaw('original_id IN (SELECT game_id FROM `w_game_categories` WHERE category_id IN(' . implode(',', $categories) . '))');
                    if ($category1 == 'my_games') {
                        $my_games = \VanguardLTE\Lib\GetHotNewMyGames::get_my_games();
                        if (count($my_games)) {
                            $games = $games->whereIn('id', $my_games);
                        } else {
                            $games = $games->where('id', 0);
                        }
                    }
                    if ($category1 == 'new') {
                        $new_games = \VanguardLTE\Lib\GetHotNewMyGames::get_new_games();
                        if (count($new_games)) {
                            $games = $games->whereIn('id', $new_games);
                        } else {
                            $games = $games->where('id', 0);
                        }
                    }
                    if ($category1 == 'hot') {
                        $hot_games = \VanguardLTE\Lib\GetHotNewMyGames::get_hot_games();
                        if (count($hot_games)) {
                            $games = $games->whereIn('id', $hot_games);
                        } else {
                            $games = $games->where('id', 0);
                        }
                    }
                } else {
                    $games = $games->where('id', 0);
                }
            }
            $detect = new \Detection\MobileDetect();
            if ($detect->isMobile() || $detect->isTablet()) {
                $games = $games->whereIn('device', [
                    0,
                    2
                ]);
            } else {
                $games = $games->whereIn('device', [
                    1,
                    2
                ]);
            }
            $games = $games->get();
            $returns = '';
            if (\Illuminate\Support\Facades\Auth::check()) // Check user auth @SeachUpdate_v0.1
            {
                $currency = (auth()->user()->present()->shop ? auth()->user()->present()->shop->currency : '');
            } else {
                $currency = 'USD'; // For visitor search put currency manual.  @SeachUpdate_v0.1
            }
            if (count($games)) {
                foreach ($games as $game) {
                    $returns .= view('frontend.Default.partials.game_search', compact('game', 'currency'));
                }
            }
            return json_encode([
                'success' => true,
                'data' => $returns
            ]);
        }
        public function go(\Illuminate\Http\Request $request, $game, $prego = '')
        {
            if (!\Auth::check()) {
                return redirect()->route('frontend.game.list')->with('modal', 'modal-login');
            }

            if (!\VanguardLTE\Services\LicenseService::canPlayGame((string)$game)) {
                return \VanguardLTE\Services\GameLicenseBlockedResponse::make($request, (string)$game);
            }

            // Demo URLs must never adopt or reset another user's account.
            $userId = \Auth::id();
            $request->session()->put('freeUserID', 0);

            $detect = new \Detection\MobileDetect();
            $object = '\VanguardLTE\Games\\' . $game . '\SlotSettings';
            $slot = class_exists($object) ? new $object($game, $userId) : null;

            // Search game object cleanly
            $gameObj = \VanguardLTE\Game::where('name', $game)->first();
            if (!$gameObj) {
                // Fallback search by id or title slug
                $gameObj = \VanguardLTE\Game::where('title', 'like', "%{$game}%")->first();
            }

            if (!$gameObj) {
                return redirect()->route('frontend.game.list');
            }
            $game = $gameObj;
            $is_api = false;

            if ($game->source_type === \VanguardLTE\Services\LegacyCompatibilityService::SOURCE_TYPE) {
                try {
                    $externalUrl = url((new \VanguardLTE\Services\LegacyCompatibilityService())->launchPath($game));
                } catch (\RuntimeException $e) {
                    return \VanguardLTE\Services\GameLicenseBlockedResponse::make($request, $game->name);
                }
                return response()->view('frontend.games.external', compact('game', 'externalUrl'))
                    ->header('Cache-Control', 'private, no-store');
            }

            if ($game->source_type === 'external_url' && !empty($game->custom_path)) {
                $externalUrl = $game->custom_path;
                return response()
                    ->view('frontend.games.external', compact('game', 'externalUrl'));
            }

            if ($game->source_type === 'custom_folder' && !empty($game->custom_path)) {
                $externalUrl = $game->custom_path;
                $url = (str_starts_with($externalUrl, 'http://') || str_starts_with($externalUrl, 'https://')) ? $externalUrl : url($externalUrl);
                return response()
                    ->view('frontend.games.external', ['game' => $game, 'externalUrl' => $url]);
            }

            if ($game->source_type === \VanguardLTE\Services\CedarGameRegistry::SOURCE_TYPE) {
                $manifest = \VanguardLTE\Services\CedarGameRegistry::manifest($game->name);
                if (!$manifest) {
                    abort(404, 'Cedar game manifest is missing or invalid.');
                }

                // First-party Cedar games run as the licensed route response itself.
                // Wrapping them in the legacy external-game iframe creates two runtime
                // signers and can leave the inner game waiting on the wrong session.
                $entry = \VanguardLTE\Services\CedarGameRegistry::root()
                    . DIRECTORY_SEPARATOR . $game->name
                    . DIRECTORY_SEPARATOR . $manifest['entry'];
                $html = file_get_contents($entry);
                if ($html === false) {
                    abort(404, 'Cedar game entry could not be read.');
                }

                return response($html, 200)
                    ->header('Content-Type', 'text/html; charset=UTF-8')
                    ->header('Cache-Control', 'private, no-store');
            }

            if (view()->exists('frontend.games.list.' . $game->name)) {
                return response()
                    ->view('frontend.games.list.' . $game->name, compact('slot', 'game', 'is_api'));
            }

            // Hosted CDN / static folder games fallback (e.g. Cedar Originals)
            $url = url('/games/' . $game->name . '/index.html');
            return response()
                ->view('frontend.games.external', ['game' => $game, 'externalUrl' => $url]);
        }
        public function progress()
        {
            if (\Illuminate\Support\Facades\Auth::check() && !auth()->user()->hasRole('user')) {
                // keep admins on frontend; legacy backend removed
            }
            if (!\Illuminate\Support\Facades\Auth::check()) {
                return redirect()->route('frontend.auth.login');
            }
            $shop_id = (\Illuminate\Support\Facades\Auth::check() ? auth()->user()->shop_id : 0);
            $shop = \VanguardLTE\Shop::find($shop_id);
            $currentSliderNum = -1;
            $category1 = '';
            $frontend = settings('frontend');
            if ($shop_id && $shop) {
                $frontend = $shop->frontend;
            }
            $games = \VanguardLTE\Game::where([
                'view' => 1,
                'shop_id' => $shop_id
            ]);
            $detect = new \Detection\MobileDetect();
            if ($detect->isMobile() || $detect->isTablet()) {
                $games = $games->whereIn('device', [
                    0,
                    2
                ]);
            } else {
                $games = $games->whereIn('device', [
                    1,
                    2
                ]);
            }
            $games = $games->get();
            $categories = false;
            if ($games) {
                $cat_ids = \VanguardLTE\GameCategory::whereIn('game_id', \VanguardLTE\Game::where([
                    'view' => 1,
                    'shop_id' => $shop_id
                ])->pluck('original_id'))->groupBy('category_id')->pluck('category_id');
                if (count($cat_ids)) {
                    $categories = \VanguardLTE\Category::whereIn('id', $cat_ids)->orderBy('position', 'ASC')->get();
                }
            }
            $progress = false;
            if ($shop && $shop->progress_active) {
                $progress = \VanguardLTE\Progress::where(['shop_id' => $shop_id])->orderBy('rating')->get();
            } else {
                return redirect()->route('frontend.game.list');
            }
            return view('frontend.' . settings('frontend') . '.pages.progress', compact('currentSliderNum', 'category1', 'categories', 'progress'));
        }
        public function faq()
        {
            if (\Illuminate\Support\Facades\Auth::check() && !auth()->user()->hasRole('user')) {
                // keep admins on frontend; legacy backend removed
            }
            if (!\Illuminate\Support\Facades\Auth::check()) {
                return redirect()->route('frontend.auth.login');
            }
            $shop_id = (\Illuminate\Support\Facades\Auth::check() ? auth()->user()->shop_id : 0);
            $shop = \VanguardLTE\Shop::find($shop_id);
            $currentSliderNum = -1;
            $category1 = '';
            $frontend = settings('frontend');
            if ($shop_id && $shop) {
                $frontend = $shop->frontend;
            }
            $games = \VanguardLTE\Game::where([
                'view' => 1,
                'shop_id' => $shop_id
            ]);
            $detect = new \Detection\MobileDetect();
            if ($detect->isMobile() || $detect->isTablet()) {
                $games = $games->whereIn('device', [
                    0,
                    2
                ]);
            } else {
                $games = $games->whereIn('device', [
                    1,
                    2
                ]);
            }
            $games = $games->get();
            $categories = false;
            if ($games) {
                $cat_ids = \VanguardLTE\GameCategory::whereIn('game_id', \VanguardLTE\Game::where([
                    'view' => 1,
                    'shop_id' => $shop_id
                ])->pluck('original_id'))->groupBy('category_id')->pluck('category_id');
                if (count($cat_ids)) {
                    $categories = \VanguardLTE\Category::whereIn('id', $cat_ids)->orderBy('position', 'ASC')->get();
                }
            }
            $faqs = \VanguardLTE\Faq::orderBy('rank', 'ASC')->get();
            if (!$faqs) {
                return redirect()->route('frontend.game.list');
            }
            return view('frontend.' . settings('frontend') . '.pages.faq', compact('currentSliderNum', 'category1', 'categories', 'faqs'));
        }
        public function bonuses()
        {
            if (\Illuminate\Support\Facades\Auth::check() && !auth()->user()->hasRole('user')) {
                // keep admins on frontend; legacy backend removed
            }
            if (!\Illuminate\Support\Facades\Auth::check()) {
                return redirect()->route('frontend.auth.login');
            }
            $shop = \VanguardLTE\Shop::find(auth()->user()->shop_id);
            $shop_id = (\Illuminate\Support\Facades\Auth::check() ? auth()->user()->shop_id : 0);
            $shop = \VanguardLTE\Shop::find($shop_id);
            $currentSliderNum = -1;
            $category1 = '';
            $frontend = settings('frontend');
            if ($shop_id && $shop) {
                $frontend = $shop->frontend;
            }
            $games = \VanguardLTE\Game::where([
                'view' => 1,
                'shop_id' => $shop_id
            ]);
            $detect = new \Detection\MobileDetect();
            if ($detect->isMobile() || $detect->isTablet()) {
                $games = $games->whereIn('device', [
                    0,
                    2
                ]);
            } else {
                $games = $games->whereIn('device', [
                    1,
                    2
                ]);
            }
            $games = $games->get();
            $categories = false;
            if ($games) {
                $cat_ids = \VanguardLTE\GameCategory::whereIn('game_id', \VanguardLTE\Game::where([
                    'view' => 1,
                    'shop_id' => $shop_id
                ])->pluck('original_id'))->groupBy('category_id')->pluck('category_id');
                if (count($cat_ids)) {
                    $categories = \VanguardLTE\Category::whereIn('id', $cat_ids)->orderBy('position', 'ASC')->get();
                }
            }
            $faqs = \VanguardLTE\Faq::orderBy('rank', 'ASC')->get();
            $bonuses = $shop->getBonusesList();
            if (!$bonuses) {
                return redirect()->route('frontend.game.list');
            }
            return view('frontend.' . settings('frontend') . '.pages.bonuses', compact('currentSliderNum', 'category1', 'categories', 'bonuses', 'shop'));
        }
        public function bonus_conditions()
        {
            if (\Illuminate\Support\Facades\Auth::check() && !auth()->user()->hasRole('user')) {
                // keep admins on frontend; legacy backend removed
            }
            if (!\Illuminate\Support\Facades\Auth::check()) {
                return redirect()->route('frontend.auth.login');
            }
            $shop = \VanguardLTE\Shop::find(auth()->user()->shop_id);
            $shop_id = (\Illuminate\Support\Facades\Auth::check() ? auth()->user()->shop_id : 0);
            $shop = \VanguardLTE\Shop::find($shop_id);
            $currentSliderNum = -1;
            $category1 = '';
            $frontend = settings('frontend');
            if ($shop_id && $shop) {
                $frontend = $shop->frontend;
            }
            $games = \VanguardLTE\Game::where([
                'view' => 1,
                'shop_id' => $shop_id
            ]);
            $detect = new \Detection\MobileDetect();
            if ($detect->isMobile() || $detect->isTablet()) {
                $games = $games->whereIn('device', [
                    0,
                    2
                ]);
            } else {
                $games = $games->whereIn('device', [
                    1,
                    2
                ]);
            }
            $games = $games->get();
            $categories = false;
            if ($games) {
                $cat_ids = \VanguardLTE\GameCategory::whereIn('game_id', \VanguardLTE\Game::where([
                    'view' => 1,
                    'shop_id' => $shop_id
                ])->pluck('original_id'))->groupBy('category_id')->pluck('category_id');
                if (count($cat_ids)) {
                    $categories = \VanguardLTE\Category::whereIn('id', $cat_ids)->orderBy('position', 'ASC')->get();
                }
            }
            $bonuses = $shop->getBonusesList();
            if (!$bonuses) {
                return redirect()->route('frontend.game.list');
            }
            return view('frontend.' . settings('frontend') . '.pages.bonus_conditions', compact('currentSliderNum', 'category1', 'categories', 'shop', 'bonuses'));
        }
        public function server(\Illuminate\Http\Request $request, $game)
        {
            /* if (\Illuminate\Support\Facades\Auth::check() && !auth()->user()->hasRole('user')) {
                echo '{"responseEvent":"error","responseType":"start","serverResponse":"Wrong User"}';
                exit();
            } */
            if (!\Auth::check()) {
                return response()->json(['status' => 'error', 'message' => 'Sign in to play.'], 401);
            }
            $legacyGame = \VanguardLTE\Game::where('name', (string) $game)->first();
            $legacyCompatibility = new \VanguardLTE\Services\LegacyCompatibilityService();
            if ($legacyGame && $legacyGame->source_type === \VanguardLTE\Services\LegacyCompatibilityService::SOURCE_TYPE) {
                try {
                    $legacyCompatibility->assertPlayable($legacyGame);
                } catch (\RuntimeException $e) {
                    return response()->json(['status' => 'error', 'message' => 'Legacy Compatibility rejected this game.'], 403);
                }
            }
            if (\VanguardLTE\Services\CedarGameRegistry::isRegisteredSlot((string) $game)) {
                return response()->json((new \VanguardLTE\Services\CedarSlotService())->handle($request, (string) $game));
            }
            if (in_array($game, \VanguardLTE\Services\CedarArcadeService::GAMES, true) && $request->has('command_id')) {
                return response()->json((new \VanguardLTE\Services\CedarArcadeService())->handle($request, $game));
            }
            if (in_array($game, \VanguardLTE\Services\CedarGameService::GAMES, true)) {
                return response()->json((new \VanguardLTE\Services\CedarGameService())->handle($request, $game));
            }
            $engine = '\\VanguardLTE\\Games\\' . $game . '\\Server';
            if (!preg_match('/^[A-Za-z0-9_]+$/D', $game) || !class_exists($engine)) {
                return response()->json(['status' => 'error', 'message' => 'Game not found.'], 404);
            }
            $sessionId = $request->sessionId ?: ($request->input('sessionId') ?: 'cedar_sess_' . auth()->user()->id . '_' . date('Ymd'));
            $subssession = \VanguardLTE\Subsession::where([
                'subsession' => $sessionId,
                'user_id' => auth()->user()->id
            ])->orderBy('created_at', 'desc')->first();
            if (settings('check_active_tab')) {
                if (!$sessionId) {
                    echo '{"responseEvent":"error","responseType":"start","serverResponse":"Wrong sessionId"}';
                    exit();
                }
                if ($subssession && !$subssession->active) {
                    echo '{"responseEvent":"error","responseType":"error","serverResponse":"Wrong sessionId"}';
                    exit();
                }
            }
            if (!$subssession) {
                $subssession = \VanguardLTE\Subsession::create([
                    'subsession' => $sessionId,
                    'user_id' => auth()->user()->id
                ]);
            }
            \VanguardLTE\Subsession::where('id', '!=', $subssession->id)->where('user_id', auth()->user()->id)->update(['active' => 0]);
            $object = '\VanguardLTE\Games\\' . $game . '\Server';
            $server = new $object();
            echo $server->get($request, $game, auth()->user()->id);
        }
        public function subsession(\Illuminate\Http\Request $request)
        {
            $sessionId = (isset($request->sessionId) ? $request->sessionId : 0);
            $subssession = \VanguardLTE\Subsession::where([
                'user_id' => auth()->user()->id,
                'subsession' => $sessionId
            ])->orderBy('created_at', 'desc')->first();
            if ($subssession && $subssession->active) {
                return json_encode(['status' => 1]);
            }
            return json_encode(['status' => 0]);
        }
    }

}
