<?php

use App\Http\Controllers\Admin\CartoonController as CartoonAdminController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\EventModeratorController;
use App\Http\Controllers\Admin\FanClashController as FanClashAdminController;
use App\Http\Controllers\Admin\FotoModerationController;
use App\Http\Controllers\Admin\LotteryAdminController;
use App\Http\Controllers\Admin\MediaDownloadController;
use App\Http\Controllers\Admin\MembershipAdminController;
use App\Http\Controllers\Admin\QuizAdminController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\StatisticsController;
use App\Http\Controllers\Admin\SurveyController as SurveyAdminController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VidiwallController;
use App\Http\Controllers\Admin\VidiwallPlayerController;
use App\Http\Controllers\Admin\VotingAdminController;
use App\Http\Controllers\Api\MobileApiController;
use App\Http\Controllers\ArtisanController;
use App\Http\Controllers\Auth\AdminAuthController;
use App\Http\Controllers\Guest\CartoonController as GuestCartoonController;
use App\Http\Controllers\Guest\EventPageController;
use App\Http\Controllers\Guest\FanClashController as GuestFanClashController;
use App\Http\Controllers\Guest\FotoBombController;
use App\Http\Controllers\Guest\LotteryController;
use App\Http\Controllers\Guest\MembershipController;
use App\Http\Controllers\Guest\QuizController as GuestQuizController;
use App\Http\Controllers\Guest\SurveyController as GuestSurveyController;
use App\Http\Controllers\Guest\VoteController;
use App\Http\Controllers\Moderator\CartoonController as ModeratorCartoonController;
use App\Http\Controllers\Moderator\DashboardController as ModeratorDashboardController;
use App\Http\Controllers\Moderator\FanClashController as ModeratorFanClashController;
use App\Http\Controllers\Moderator\FotoModerationController as ModeratorFotoController;
use App\Http\Controllers\Moderator\LotteryController as ModeratorLotteryController;
use App\Http\Controllers\Moderator\MembershipController as ModeratorMembershipController;
use App\Http\Controllers\Moderator\QuizController as ModeratorQuizController;
use App\Http\Controllers\Moderator\StatisticsController as ModeratorStatisticsController;
use App\Http\Controllers\Moderator\SurveyController as ModeratorSurveyController;
use App\Http\Controllers\Moderator\VidiwallPlayerController as ModeratorVidiwallPlayerController;
use App\Http\Controllers\Moderator\VotingController as ModeratorVotingController;
use App\Models\ActivityLog;
use Illuminate\Support\Facades\Route;

Route::get('/e/{slug}', [EventPageController::class, 'index'])->middleware('track.view:landing')->name('event.landing');
Route::post('/e/{slug}/session', [EventPageController::class, 'startSession'])->name('event.session.start');
Route::post('/e/{slug}/foto/upload', [FotoBombController::class, 'upload'])->name('fotobomb.upload');
Route::get('/e/{slug}/vote/status', [VoteController::class, 'status'])->name('vote.status');
Route::post('/e/{slug}/vote', [VoteController::class, 'store'])->name('vote.store');
Route::post('/e/{slug}/lottery', [LotteryController::class, 'enter'])->name('lottery.enter');
Route::post('/e/{slug}/membership', [MembershipController::class, 'signup'])->name('membership.signup');
Route::get('/e/{slug}/quiz/status', [GuestQuizController::class, 'status'])->name('quiz.guest.status');
Route::get('/e/{slug}/quiz/results', [GuestQuizController::class, 'results'])->name('quiz.guest.results');
Route::post('/e/{slug}/quiz/answer', [GuestQuizController::class, 'answer'])->name('quiz.guest.answer');
Route::get('/e/{slug}/clash/status', [GuestFanClashController::class, 'status'])->name('fanclash.guest.status');
Route::post('/e/{slug}/clash/tap', [GuestFanClashController::class, 'tap'])->name('fanclash.guest.tap');
Route::post('/e/{slug}/survey', [GuestSurveyController::class, 'submit'])->name('survey.guest.submit');
Route::post('/e/{slug}/cartoon', [GuestCartoonController::class, 'store'])->middleware('throttle:cartoon-uploads')->name('cartoon.guest.store');
Route::get('/e/{slug}/cartoon/{cartoon}/status', [GuestCartoonController::class, 'status'])->whereNumber('cartoon')->middleware('throttle:cartoon-reads')->name('cartoon.guest.status');
Route::get('/e/{slug}/cartoon/{cartoon}/download', [GuestCartoonController::class, 'download'])->whereNumber('cartoon')->middleware('throttle:cartoon-reads')->name('cartoon.guest.download');

Route::get('/screen/{slug}', [VidiwallController::class, 'show'])->middleware('track.view:vidiwall')->name('vidiwall.show');
Route::get('/screen/{slug}/feed', [VidiwallController::class, 'feed'])->name('vidiwall.feed');
Route::get('/screen/{slug}/clash/feed', [VidiwallController::class, 'clashFeed'])->name('vidiwall.clash.feed');
Route::get('/screen/{slug}/lottery/feed', [VidiwallController::class, 'lotteryFeed'])->name('vidiwall.lottery.feed');
Route::get('/screen/{slug}/voting/feed', [VidiwallController::class, 'votingFeed'])->name('vidiwall.voting.feed');

Route::get('login', [AdminAuthController::class, 'showLogin'])->name('login');

Route::get('rmv-last', function () {
    $last = ActivityLog::latest()->first();
    if ($last) {
        $last->delete();
    }

    return 'deleted';
});
//
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AdminAuthController::class, 'login'])->name('login.post');
    Route::post('logout', [AdminAuthController::class, 'logout'])->name('logout');

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('/artisan', ArtisanController::class);
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('media-downloads', [MediaDownloadController::class, 'index'])->name('media-downloads.index');
        Route::post('media-downloads', [MediaDownloadController::class, 'download'])->name('media-downloads.download');

        Route::get('events/link-check', [EventController::class, 'checkLink'])->name('events.link-check');
        Route::resource('events', EventController::class);
        Route::post('events/{event}/generate-qr', [EventController::class, 'generateQr'])->name('events.generate-qr');
        Route::post('events/{event}/toggle-module', [EventController::class, 'toggleModule'])->name('events.toggle-module');
        Route::post('events/{event}/duplicate', [EventController::class, 'duplicate'])->name('events.duplicate');
        Route::post('events/{event}/archive', [EventController::class, 'archive'])->name('events.archive');
        Route::post('events/{event}/restore', [EventController::class, 'restore'])->name('events.restore');
        Route::get('events/{event}/preview', [EventController::class, 'preview'])->name('events.preview');
        Route::get('events/{event}/fotos', [FotoModerationController::class, 'index'])->name('fotos.index');
        Route::get('events/{event}/fotos/status', [FotoModerationController::class, 'status'])->name('fotos.status');
        Route::get('events/{event}/fotos/archived', [FotoModerationController::class, 'archived'])->name('fotos.archived');
        Route::post('events/{event}/fotos/archive', [FotoModerationController::class, 'archive'])->name('fotos.archive');
        Route::post('events/{event}/fotos/archived/restore', [FotoModerationController::class, 'restoreArchive'])->name('fotos.restore-archive');
        Route::post('events/{event}/fotos/archived/{archivedFotoUpload}/restore', [FotoModerationController::class, 'restoreArchived'])->scopeBindings()->name('fotos.restore-archived');
        Route::post('fotos/{foto}/approve', [FotoModerationController::class, 'approve'])->name('fotos.approve');
        Route::post('fotos/{foto}/reject', [FotoModerationController::class, 'reject'])->name('fotos.reject');
        Route::post('fotos/{foto}/remove-from-screen', [FotoModerationController::class, 'removeFromScreen'])->name('fotos.remove-from-screen');
        Route::delete('fotos/{foto}', [FotoModerationController::class, 'destroy'])->name('fotos.destroy');
        Route::get('events/{event}/fotos/export', [FotoModerationController::class, 'export'])->name('fotos.export');
        Route::get('events/{event}/fotos/download-all', [FotoModerationController::class, 'downloadAll'])->name('fotos.download-all');

        Route::get('events/{event}/player', [VidiwallPlayerController::class, 'index'])->name('player.index');
        Route::get('events/{event}/player/status', [VidiwallPlayerController::class, 'status'])->name('player.status');
        Route::post('events/{event}/player/play', [VidiwallPlayerController::class, 'play'])->name('player.play');
        Route::post('events/{event}/player/pause', [VidiwallPlayerController::class, 'pause'])->name('player.pause');
        Route::post('events/{event}/player/stop', [VidiwallPlayerController::class, 'stop'])->name('player.stop');
        Route::post('events/{event}/player/next', [VidiwallPlayerController::class, 'next'])->name('player.next');
        Route::post('events/{event}/player/previous', [VidiwallPlayerController::class, 'previous'])->name('player.previous');
        Route::post('events/{event}/player/loop', [VidiwallPlayerController::class, 'loop'])->name('player.loop');
        Route::post('events/{event}/player/qr', [VidiwallPlayerController::class, 'qr'])->name('player.qr');
        Route::post('events/{event}/player/photo-seconds', [VidiwallPlayerController::class, 'photoSeconds'])->name('player.photo-seconds');
        Route::post('events/{event}/player/photos-per-screen', [VidiwallPlayerController::class, 'photosPerScreen'])->name('player.photos-per-screen');
        Route::put('events/{event}/player/order', [VidiwallPlayerController::class, 'reorder'])->name('player.reorder');
        Route::post('events/{event}/player/fotos/{fotoUpload}/play', [VidiwallPlayerController::class, 'playFrom'])->scopeBindings()->name('player.play-from');
        Route::post('events/{event}/player/fotos/{fotoUpload}/next', [VidiwallPlayerController::class, 'playNext'])->scopeBindings()->name('player.play-next');
        Route::get('events/{event}/lottery', [LotteryAdminController::class, 'index'])->name('lottery.index');
        Route::post('events/{event}/lottery/draw', [LotteryAdminController::class, 'draw'])->name('lottery.draw');
        Route::post('events/{event}/lottery/reset', [LotteryAdminController::class, 'reset'])->name('lottery.reset');
        Route::delete('lottery/{entry}', [LotteryAdminController::class, 'destroy'])->name('lottery.destroy');
        Route::get('events/{event}/lottery/export', [LotteryAdminController::class, 'export'])->name('lottery.export');
        Route::post('events/{event}/lottery/winners/{lotteryEntry}/redraw', [LotteryAdminController::class, 'redraw'])->scopeBindings()->name('lottery.redraw');
        Route::post('events/{event}/lottery/winners/{lotteryEntry}/release', [LotteryAdminController::class, 'release'])->scopeBindings()->name('lottery.release');
        Route::get('events/{event}/lottery/screen', [LotteryAdminController::class, 'screen'])->name('lottery.screen');
        Route::put('events/{event}/lottery/screen', [LotteryAdminController::class, 'updateScreen'])->name('lottery.screen.update');
        Route::post('events/{event}/lottery/screen/winners/{lotteryEntry}', [LotteryAdminController::class, 'showWinner'])->scopeBindings()->name('lottery.screen.winner');
        Route::post('events/{event}/lottery/screen/board', [LotteryAdminController::class, 'showBoard'])->name('lottery.screen.board');
        Route::post('events/{event}/lottery/screen/reveal', [LotteryAdminController::class, 'revealNow'])->name('lottery.screen.reveal');
        Route::post('events/{event}/lottery/screen/hide', [LotteryAdminController::class, 'hideScreen'])->name('lottery.screen.hide');
        Route::get('events/{event}/voting', [VotingAdminController::class, 'index'])->name('voting.index');
        Route::post('events/{event}/voting/start', [VotingAdminController::class, 'start'])->name('voting.start');
        Route::post('events/{event}/voting/close', [VotingAdminController::class, 'close'])->name('voting.close');
        Route::post('events/{event}/voting/extend', [VotingAdminController::class, 'extend'])->name('voting.extend');
        Route::post('events/{event}/voting/timer', [VotingAdminController::class, 'updateTimer'])->name('voting.timer');
        Route::post('events/{event}/voting/reopen', [VotingAdminController::class, 'reopen'])->name('voting.reopen');
        Route::post('events/{event}/voting/reset', [VotingAdminController::class, 'reset'])->name('voting.reset');
        Route::get('events/{event}/voting/export', [VotingAdminController::class, 'export'])->name('voting.export');
        Route::get('events/{event}/voting/screen', [VotingAdminController::class, 'screen'])->name('voting.screen');
        Route::put('events/{event}/voting/screen', [VotingAdminController::class, 'updateScreen'])->name('voting.screen.update');
        Route::post('events/{event}/voting/screen/live', [VotingAdminController::class, 'showLive'])->name('voting.screen.live');
        Route::post('events/{event}/voting/screen/reveal', [VotingAdminController::class, 'reveal'])->name('voting.screen.reveal');
        Route::post('events/{event}/voting/screen/podium', [VotingAdminController::class, 'showPodium'])->name('voting.screen.podium');
        Route::post('events/{event}/voting/screen/reveal-now', [VotingAdminController::class, 'revealNow'])->name('voting.screen.reveal-now');
        Route::post('events/{event}/voting/screen/hide', [VotingAdminController::class, 'hideScreen'])->name('voting.screen.hide');
        Route::post('events/{event}/voting/screen/finish', [VotingAdminController::class, 'finish'])->name('voting.screen.finish');
        Route::get('events/{event}/membership', [MembershipAdminController::class, 'index'])->name('membership.index');
        Route::delete('membership/{member}', [MembershipAdminController::class, 'destroy'])->name('membership.destroy');
        Route::get('events/{event}/membership/export', [MembershipAdminController::class, 'export'])->name('membership.export');
        Route::resource('users', UserController::class)->middleware('superadmin');

        Route::get('events/{event}/quiz', [QuizAdminController::class, 'index'])->name('quiz.index');
        Route::post('events/{event}/quiz/questions', [QuizAdminController::class, 'storeQuestion'])->name('quiz.questions.store');
        Route::put('quiz/questions/{question}', [QuizAdminController::class, 'updateQuestion'])->name('quiz.questions.update');
        Route::delete('quiz/questions/{question}', [QuizAdminController::class, 'destroyQuestion'])->name('quiz.questions.destroy');
        Route::post('events/{event}/quiz/settings', [QuizAdminController::class, 'updateSettings'])->name('quiz.settings');
        Route::post('events/{event}/quiz/start', [QuizAdminController::class, 'startRound'])->name('quiz.start');
        Route::post('events/{event}/quiz/end', [QuizAdminController::class, 'endRound'])->name('quiz.end');
        Route::get('events/{event}/quiz/{round}/leaderboard', [QuizAdminController::class, 'leaderboard'])->name('quiz.leaderboard');
        Route::post('quiz/rounds/{round}/reset', [QuizAdminController::class, 'resetRound'])->name('quiz.rounds.reset');
        Route::get('events/{event}/quiz/export', [QuizAdminController::class, 'export'])->name('quiz.export');

        Route::get('events/{event}/fanclash', [FanClashAdminController::class, 'index'])->name('fanclash.index');
        Route::get('events/{event}/fanclash/screen', [FanClashAdminController::class, 'screen'])->name('fanclash.screen');
        Route::post('events/{event}/fanclash/prepare', [FanClashAdminController::class, 'prepare'])->name('fanclash.prepare');
        Route::post('events/{event}/fanclash/start', [FanClashAdminController::class, 'start'])->name('fanclash.start');
        Route::post('events/{event}/fanclash/end', [FanClashAdminController::class, 'end'])->name('fanclash.end');
        Route::post('events/{event}/fanclash/extend', [FanClashAdminController::class, 'extend'])->name('fanclash.extend');
        Route::post('events/{event}/fanclash/show', [FanClashAdminController::class, 'show'])->name('fanclash.show');
        Route::post('events/{event}/fanclash/hide', [FanClashAdminController::class, 'hide'])->name('fanclash.hide');
        Route::post('events/{event}/fanclash/finish', [FanClashAdminController::class, 'finish'])->name('fanclash.finish');
        Route::post('events/{event}/fanclash/cancel', [FanClashAdminController::class, 'cancel'])->name('fanclash.cancel');
        Route::put('events/{event}/fanclash/screen', [FanClashAdminController::class, 'updateScreen'])->name('fanclash.screen.update');
        Route::post('events/{event}/fanclash/matchups', [FanClashAdminController::class, 'storeMatchup'])->name('fanclash.matchups.store');
        Route::put('events/{event}/fanclash/matchups/{fanClashMatchup}', [FanClashAdminController::class, 'updateMatchup'])->scopeBindings()->name('fanclash.matchups.update');
        Route::delete('events/{event}/fanclash/matchups/{fanClashMatchup}', [FanClashAdminController::class, 'destroyMatchup'])->scopeBindings()->name('fanclash.matchups.destroy');
        Route::delete('events/{event}/fanclash/rounds/{fanClashRound}', [FanClashAdminController::class, 'destroyRound'])->scopeBindings()->name('fanclash.rounds.destroy');
        Route::get('events/{event}/fanclash/export', [FanClashAdminController::class, 'export'])->name('fanclash.export');

        Route::get('events/{event}/survey', [SurveyAdminController::class, 'index'])->name('survey.index');
        Route::post('events/{event}/survey/questions', [SurveyAdminController::class, 'storeQuestion'])->name('survey.questions.store');
        Route::put('events/{event}/survey/questions/{surveyQuestion}', [SurveyAdminController::class, 'updateQuestion'])->scopeBindings()->name('survey.questions.update');
        Route::delete('events/{event}/survey/questions/{surveyQuestion}', [SurveyAdminController::class, 'destroyQuestion'])->scopeBindings()->name('survey.questions.destroy');
        Route::put('events/{event}/survey/order', [SurveyAdminController::class, 'reorderQuestions'])->name('survey.questions.reorder');
        Route::post('events/{event}/survey/reset', [SurveyAdminController::class, 'resetResponses'])->name('survey.reset');
        Route::get('events/{event}/survey/export', [SurveyAdminController::class, 'export'])->name('survey.export');

        Route::get('events/{event}/cartoon', [CartoonAdminController::class, 'index'])->name('cartoon.index');
        Route::put('events/{event}/cartoon/settings', [CartoonAdminController::class, 'updateSettings'])->name('cartoon.settings');
        Route::post('events/{event}/cartoon/sponsors', [CartoonAdminController::class, 'storeSponsor'])->name('cartoon.sponsors.store');
        Route::put('events/{event}/cartoon/sponsors/order', [CartoonAdminController::class, 'reorderSponsors'])->name('cartoon.sponsors.reorder');
        Route::put('events/{event}/cartoon/sponsors/{cartoonSponsor}', [CartoonAdminController::class, 'updateSponsor'])->scopeBindings()->name('cartoon.sponsors.update');
        Route::post('events/{event}/cartoon/sponsors/{cartoonSponsor}/toggle', [CartoonAdminController::class, 'toggleSponsor'])->scopeBindings()->name('cartoon.sponsors.toggle');
        Route::delete('events/{event}/cartoon/sponsors/{cartoonSponsor}', [CartoonAdminController::class, 'destroySponsor'])->scopeBindings()->name('cartoon.sponsors.destroy');
        Route::post('events/{event}/cartoon/tests', [CartoonAdminController::class, 'storeTest'])->name('cartoon.tests.store');
        Route::get('events/{event}/cartoon/status', [CartoonAdminController::class, 'status'])->name('cartoon.status');
        Route::post('events/{event}/cartoon/cartoons/{cartoon}/retry', [CartoonAdminController::class, 'retry'])->scopeBindings()->name('cartoon.retry');
        Route::post('events/{event}/cartoon/cartoons/{cartoon}/reframe', [CartoonAdminController::class, 'reframe'])->scopeBindings()->name('cartoon.reframe');
        Route::get('events/{event}/cartoon/cartoons/{cartoon}/download', [CartoonAdminController::class, 'download'])->scopeBindings()->name('cartoon.download');
        Route::delete('events/{event}/cartoon/cartoons/{cartoon}', [CartoonAdminController::class, 'destroy'])->scopeBindings()->name('cartoon.destroy');

        Route::get('events/{event}/statistics', [StatisticsController::class, 'index'])->name('statistics.index');
        Route::get('events/{event}/statistics/report', [StatisticsController::class, 'report'])->name('statistics.report');

        Route::get('events/{event}/moderators', [EventModeratorController::class, 'index'])->name('events.moderators');
        Route::post('events/{event}/moderators', [EventModeratorController::class, 'store'])->name('events.moderators.store');
        Route::delete('events/{event}/moderators/{user}', [EventModeratorController::class, 'destroy'])->name('events.moderators.destroy');

        Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
        Route::post('settings', [SettingsController::class, 'update'])->name('settings.update');
    });
});

Route::prefix('api/v1')->middleware(['auth:sanctum', 'admin'])->group(function () {
    Route::get('dashboard', [MobileApiController::class, 'dashboard']);
    Route::get('events/{event}/fotos/pending', [MobileApiController::class, 'pendingFotos']);
    Route::post('fotos/{foto}/approve', [MobileApiController::class, 'approveFoto']);
    Route::post('fotos/{foto}/reject', [MobileApiController::class, 'rejectFoto']);
    Route::post('fotos/{foto}/push-to-screen', [MobileApiController::class, 'pushToScreen']);
    Route::get('events/{event}/stats', [MobileApiController::class, 'eventStats']);
    Route::post('events/{event}/toggle-module', [MobileApiController::class, 'toggleModule']);
});
Route::post('api/v1/login', [MobileApiController::class, 'login']);
Route::post('api/v1/logout', [MobileApiController::class, 'logout'])->middleware('auth:sanctum');

Route::get('/', fn () => redirect()->route('admin.dashboard'));

Route::prefix('moderator')->name('moderator.')->middleware(['auth', 'event.moderator'])->group(function () {
    Route::get('{event}', [ModeratorDashboardController::class, 'index'])->name('dashboard');

    Route::get('{event}/statistics', [ModeratorStatisticsController::class, 'index'])->name('statistics.index');
    Route::get('{event}/statistics/report', [ModeratorStatisticsController::class, 'report'])->name('statistics.report');

    Route::get('{event}/fotos', [ModeratorFotoController::class, 'index'])->name('fotos.index');
    Route::get('{event}/fotos/status', [ModeratorFotoController::class, 'status'])->name('fotos.status');
    Route::get('{event}/fotos/archived', [ModeratorFotoController::class, 'archived'])->name('fotos.archived');
    Route::post('{event}/fotos/archive', [ModeratorFotoController::class, 'archive'])->name('fotos.archive');
    Route::post('{event}/fotos/archived/restore', [ModeratorFotoController::class, 'restoreArchive'])->name('fotos.restore-archive');
    Route::post('{event}/fotos/archived/{archivedFotoUpload}/restore', [ModeratorFotoController::class, 'restoreArchived'])->scopeBindings()->name('fotos.restore-archived');
    Route::post('{event}/fotos/{foto}/approve', [ModeratorFotoController::class, 'approve'])->name('fotos.approve');
    Route::post('{event}/fotos/{foto}/reject', [ModeratorFotoController::class, 'reject'])->name('fotos.reject');
    Route::post('{event}/fotos/{foto}/remove-from-screen', [ModeratorFotoController::class, 'removeFromScreen'])->name('fotos.remove-from-screen');
    Route::delete('{event}/fotos/{foto}', [ModeratorFotoController::class, 'destroy'])->name('fotos.destroy');
    Route::get('{event}/fotos/export', [ModeratorFotoController::class, 'export'])->name('fotos.export');
    Route::get('{event}/fotos/download-all', [ModeratorFotoController::class, 'downloadAll'])->name('fotos.download-all');

    Route::get('{event}/player', [ModeratorVidiwallPlayerController::class, 'index'])->name('player.index');
    Route::get('{event}/player/status', [ModeratorVidiwallPlayerController::class, 'status'])->name('player.status');
    Route::post('{event}/player/play', [ModeratorVidiwallPlayerController::class, 'play'])->name('player.play');
    Route::post('{event}/player/pause', [ModeratorVidiwallPlayerController::class, 'pause'])->name('player.pause');
    Route::post('{event}/player/stop', [ModeratorVidiwallPlayerController::class, 'stop'])->name('player.stop');
    Route::post('{event}/player/next', [ModeratorVidiwallPlayerController::class, 'next'])->name('player.next');
    Route::post('{event}/player/previous', [ModeratorVidiwallPlayerController::class, 'previous'])->name('player.previous');
    Route::post('{event}/player/loop', [ModeratorVidiwallPlayerController::class, 'loop'])->name('player.loop');
    Route::post('{event}/player/qr', [ModeratorVidiwallPlayerController::class, 'qr'])->name('player.qr');
    Route::post('{event}/player/photo-seconds', [ModeratorVidiwallPlayerController::class, 'photoSeconds'])->name('player.photo-seconds');
    Route::post('{event}/player/photos-per-screen', [ModeratorVidiwallPlayerController::class, 'photosPerScreen'])->name('player.photos-per-screen');
    Route::put('{event}/player/order', [ModeratorVidiwallPlayerController::class, 'reorder'])->name('player.reorder');
    Route::post('{event}/player/fotos/{fotoUpload}/play', [ModeratorVidiwallPlayerController::class, 'playFrom'])->scopeBindings()->name('player.play-from');
    Route::post('{event}/player/fotos/{fotoUpload}/next', [ModeratorVidiwallPlayerController::class, 'playNext'])->scopeBindings()->name('player.play-next');

    Route::get('{event}/lottery', [ModeratorLotteryController::class, 'index'])->name('lottery.index');
    Route::post('{event}/lottery/draw', [ModeratorLotteryController::class, 'draw'])->name('lottery.draw');
    Route::post('{event}/lottery/reset', [ModeratorLotteryController::class, 'reset'])->name('lottery.reset');
    Route::delete('{event}/lottery/{lotteryEntry}', [ModeratorLotteryController::class, 'destroyEntry'])->scopeBindings()->name('lottery.destroy');
    Route::get('{event}/lottery/export', [ModeratorLotteryController::class, 'export'])->name('lottery.export');
    Route::post('{event}/lottery/winners/{lotteryEntry}/redraw', [ModeratorLotteryController::class, 'redraw'])->scopeBindings()->name('lottery.redraw');
    Route::post('{event}/lottery/winners/{lotteryEntry}/release', [ModeratorLotteryController::class, 'release'])->scopeBindings()->name('lottery.release');
    Route::get('{event}/lottery/screen', [ModeratorLotteryController::class, 'screen'])->name('lottery.screen');
    Route::put('{event}/lottery/screen', [ModeratorLotteryController::class, 'updateScreen'])->name('lottery.screen.update');
    Route::post('{event}/lottery/screen/winners/{lotteryEntry}', [ModeratorLotteryController::class, 'showWinner'])->scopeBindings()->name('lottery.screen.winner');
    Route::post('{event}/lottery/screen/board', [ModeratorLotteryController::class, 'showBoard'])->name('lottery.screen.board');
    Route::post('{event}/lottery/screen/reveal', [ModeratorLotteryController::class, 'revealNow'])->name('lottery.screen.reveal');
    Route::post('{event}/lottery/screen/hide', [ModeratorLotteryController::class, 'hideScreen'])->name('lottery.screen.hide');

    Route::get('{event}/voting', [ModeratorVotingController::class, 'index'])->name('voting.index');
    Route::post('{event}/voting/start', [ModeratorVotingController::class, 'start'])->name('voting.start');
    Route::post('{event}/voting/close', [ModeratorVotingController::class, 'close'])->name('voting.close');
    Route::post('{event}/voting/extend', [ModeratorVotingController::class, 'extend'])->name('voting.extend');
    Route::post('{event}/voting/timer', [ModeratorVotingController::class, 'updateTimer'])->name('voting.timer');
    Route::post('{event}/voting/reopen', [ModeratorVotingController::class, 'reopen'])->name('voting.reopen');
    Route::post('{event}/voting/reset', [ModeratorVotingController::class, 'reset'])->name('voting.reset');
    Route::get('{event}/voting/export', [ModeratorVotingController::class, 'export'])->name('voting.export');
    Route::get('{event}/voting/screen', [ModeratorVotingController::class, 'screen'])->name('voting.screen');
    Route::put('{event}/voting/screen', [ModeratorVotingController::class, 'updateScreen'])->name('voting.screen.update');
    Route::post('{event}/voting/screen/live', [ModeratorVotingController::class, 'showLive'])->name('voting.screen.live');
    Route::post('{event}/voting/screen/reveal', [ModeratorVotingController::class, 'reveal'])->name('voting.screen.reveal');
    Route::post('{event}/voting/screen/podium', [ModeratorVotingController::class, 'showPodium'])->name('voting.screen.podium');
    Route::post('{event}/voting/screen/reveal-now', [ModeratorVotingController::class, 'revealNow'])->name('voting.screen.reveal-now');
    Route::post('{event}/voting/screen/hide', [ModeratorVotingController::class, 'hideScreen'])->name('voting.screen.hide');
    Route::post('{event}/voting/screen/finish', [ModeratorVotingController::class, 'finish'])->name('voting.screen.finish');

    Route::get('{event}/membership', [ModeratorMembershipController::class, 'index'])->name('membership.index');
    Route::delete('{event}/membership/{member}', [ModeratorMembershipController::class, 'destroy'])->name('membership.destroy');
    Route::get('{event}/membership/export', [ModeratorMembershipController::class, 'export'])->name('membership.export');

    Route::get('{event}/quiz', [ModeratorQuizController::class, 'index'])->name('quiz.index');
    Route::post('{event}/quiz/questions', [ModeratorQuizController::class, 'storeQuestion'])->name('quiz.questions.store');
    Route::put('{event}/quiz/questions/{question}', [ModeratorQuizController::class, 'updateQuestion'])->name('quiz.questions.update');
    Route::delete('{event}/quiz/questions/{question}', [ModeratorQuizController::class, 'destroyQuestion'])->name('quiz.questions.destroy');
    Route::post('{event}/quiz/settings', [ModeratorQuizController::class, 'updateSettings'])->name('quiz.settings');
    Route::post('{event}/quiz/start', [ModeratorQuizController::class, 'startRound'])->name('quiz.start');
    Route::post('{event}/quiz/end', [ModeratorQuizController::class, 'endRound'])->name('quiz.end');
    Route::get('{event}/quiz/{round}/leaderboard', [ModeratorQuizController::class, 'leaderboard'])->name('quiz.leaderboard');
    Route::post('{event}/quiz/rounds/{round}/reset', [ModeratorQuizController::class, 'resetRound'])->name('quiz.rounds.reset');
    Route::get('{event}/quiz/export', [ModeratorQuizController::class, 'export'])->name('quiz.export');

    Route::get('{event}/fanclash', [ModeratorFanClashController::class, 'index'])->name('fanclash.index');
    Route::get('{event}/fanclash/screen', [ModeratorFanClashController::class, 'screen'])->name('fanclash.screen');
    Route::post('{event}/fanclash/prepare', [ModeratorFanClashController::class, 'prepare'])->name('fanclash.prepare');
    Route::post('{event}/fanclash/start', [ModeratorFanClashController::class, 'start'])->name('fanclash.start');
    Route::post('{event}/fanclash/end', [ModeratorFanClashController::class, 'end'])->name('fanclash.end');
    Route::post('{event}/fanclash/extend', [ModeratorFanClashController::class, 'extend'])->name('fanclash.extend');
    Route::post('{event}/fanclash/show', [ModeratorFanClashController::class, 'show'])->name('fanclash.show');
    Route::post('{event}/fanclash/hide', [ModeratorFanClashController::class, 'hide'])->name('fanclash.hide');
    Route::post('{event}/fanclash/finish', [ModeratorFanClashController::class, 'finish'])->name('fanclash.finish');
    Route::post('{event}/fanclash/cancel', [ModeratorFanClashController::class, 'cancel'])->name('fanclash.cancel');
    Route::put('{event}/fanclash/screen', [ModeratorFanClashController::class, 'updateScreen'])->name('fanclash.screen.update');
    Route::post('{event}/fanclash/matchups', [ModeratorFanClashController::class, 'storeMatchup'])->name('fanclash.matchups.store');
    Route::put('{event}/fanclash/matchups/{fanClashMatchup}', [ModeratorFanClashController::class, 'updateMatchup'])->scopeBindings()->name('fanclash.matchups.update');
    Route::delete('{event}/fanclash/matchups/{fanClashMatchup}', [ModeratorFanClashController::class, 'destroyMatchup'])->scopeBindings()->name('fanclash.matchups.destroy');
    Route::delete('{event}/fanclash/rounds/{fanClashRound}', [ModeratorFanClashController::class, 'destroyRound'])->scopeBindings()->name('fanclash.rounds.destroy');
    Route::get('{event}/fanclash/export', [ModeratorFanClashController::class, 'export'])->name('fanclash.export');

    Route::get('{event}/cartoon', [ModeratorCartoonController::class, 'index'])->name('cartoon.index');
    Route::get('{event}/cartoon/status', [ModeratorCartoonController::class, 'status'])->name('cartoon.status');
    Route::post('{event}/cartoon/cartoons/{cartoon}/retry', [ModeratorCartoonController::class, 'retry'])->scopeBindings()->name('cartoon.retry');
    Route::get('{event}/cartoon/cartoons/{cartoon}/download', [ModeratorCartoonController::class, 'download'])->scopeBindings()->name('cartoon.download');

    Route::get('{event}/survey', [ModeratorSurveyController::class, 'index'])->name('survey.index');
    Route::post('{event}/survey/questions', [ModeratorSurveyController::class, 'storeQuestion'])->name('survey.questions.store');
    Route::put('{event}/survey/questions/{surveyQuestion}', [ModeratorSurveyController::class, 'updateQuestion'])->scopeBindings()->name('survey.questions.update');
    Route::delete('{event}/survey/questions/{surveyQuestion}', [ModeratorSurveyController::class, 'destroyQuestion'])->scopeBindings()->name('survey.questions.destroy');
    Route::put('{event}/survey/order', [ModeratorSurveyController::class, 'reorderQuestions'])->name('survey.questions.reorder');
    Route::post('{event}/survey/reset', [ModeratorSurveyController::class, 'resetResponses'])->name('survey.reset');
    Route::get('{event}/survey/export', [ModeratorSurveyController::class, 'export'])->name('survey.export');
});
