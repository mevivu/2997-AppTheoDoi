<?php

use App\Api\V1\Http\Controllers\Auth\AuthController;
use App\Api\V1\Http\Controllers\User\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

//auth
Route::prefix('auth')->controller(AuthController::class)
    ->group(function () {
        Route::post('/login', 'login');
        Route::post('/logout', 'logout');
        Route::post('/check-token', 'checkToken');
        Route::get('/', 'show');
        Route::post('/verification-otp', 'verificationOtp');
        Route::post('/resend-otp', 'resendOtp');
        Route::post('/check-email-phone', 'checkEmailOrPhoneExist');
        Route::put('/update-password', 'forgotPassword');
        Route::put('/change-password', 'updatePassword');
        Route::put('/update-email', 'updateEmail');
        Route::put('/update-device-token', 'updateDeviceToken')->name('updateToken');

    });

//auth
Route::prefix('users')->controller(UserController::class)
    ->group(function () {
        Route::post('/register', 'register');
        Route::post('/update', 'update');
        Route::get('/check-referral-code', 'checkReferralCode');
        Route::post('/apply-referral-code', 'applyReferralCode');
        Route::post('/accept-affiliate-terms', 'acceptAffiliateTerms');
    });

//notification
Route::controller(App\Api\V1\Http\Controllers\Notification\NotificationController::class)
    ->prefix('/notifications')
    ->as('notification.')
    ->group(function () {
        Route::get('/get-all', 'index');
        Route::get('/{id}', 'detail');
        Route::put('/read', 'updateStatusRead');
        Route::post('/read-all', 'updateAllStatusReadAll');
        Route::delete('/delete-all', 'deleteAllByUser');
        Route::delete('/{id}', 'delete');
    });
Route::controller(App\Api\V1\Http\Controllers\Support\SupportController::class)
    ->prefix('/supports')
    ->as('support.')
    ->group(function () {
        Route::get('/', 'index');
        Route::get('/{id}', 'show');
    });

Route::controller(App\Api\V1\Http\Controllers\Transaction\TransactionController::class)
    ->prefix('/transactions')
    ->as('transaction.')
    ->group(function () {
        Route::get('/', 'index');
        Route::get('/{id}', 'show');
    });

// KYC - Xác minh danh tính CCCD & MST
Route::controller(App\Api\V1\Http\Controllers\User\KycController::class)
    ->prefix('/user/kyc')
    ->as('user.kyc.')
    ->middleware('auth:api')
    ->group(function () {
        Route::get('/status', 'getStatus');
        Route::post('/update', 'update');
    });

// Affiliate Withdrawal & Transaction History
Route::controller(App\Api\V1\Http\Controllers\Transaction\WithdrawController::class)
    ->prefix('/affiliate')
    ->as('affiliate.')
    ->middleware('auth:api')
    ->group(function () {
        Route::get('/transactions', 'getTransactions');
    });

Route::controller(App\Api\V1\Http\Controllers\Transaction\WithdrawController::class)
    ->prefix('/affiliate/withdraw')
    ->as('affiliate.withdraw.')
    ->middleware('auth:api')
    ->group(function () {
        Route::get('/config', 'getConfig');
        Route::post('/request', 'requestWithdraw');
    });

// Assessment
Route::controller(\App\Api\V1\Http\Controllers\Assessment\AssessmentController::class)
    ->prefix('/assessment')
    ->as('assessment.')
    ->group(function () {
        Route::get('/', 'index');
    });
// Child
Route::controller(\App\Api\V1\Http\Controllers\Child\ChildController::class)
    ->prefix('/children')
    ->as('child.')
    ->group(function () {
        Route::get('/default-avatars', 'getDefaultAvatars');
        Route::get('/', 'index');
        Route::get('/{id}', 'show');
        Route::post('/', 'store');
        Route::post('/update', 'update');
        Route::post('/sync', 'syncChildren');
        Route::delete('/{id}', 'delete');
    });
Route::controller(\App\Api\V1\Http\Controllers\Classes\ClassesController::class)
    ->prefix("/class")
    ->as('classes.')
    ->group(function () {
        Route::get('/', 'index');
        Route::get('/subject/{id}', 'findSubjectsByClasses');
    });

// Package
Route::controller(\App\Api\V1\Http\Controllers\Package\PackageController::class)
    ->prefix('/packages')
    ->as('package.')
    ->group(function () {
        Route::get('/', 'index');
        Route::get('/current', 'getCurrentUserPackage');
        Route::post('/buy', 'purchasePackage');
    });

Route::controller(App\Api\V1\Http\Controllers\Purchase\PurchaseController::class)
    ->prefix('/purchase')
    ->as('purchase.')
    ->group(function () {
        Route::post('/google-play', 'verifyPurchaseGooglePlay');
        Route::post('/apple-store', 'verifyPurchaseAppleStore');
        Route::post('/google-play/upgrade', 'verifyUpgradeGooglePlay');
        Route::post('/apple-store/upgrade', 'verifyUpgradeAppleStore');
        Route::post('/google-play/webhook', 'googlePlayWebhook');
    });

// Journal Milestones
Route::controller(\App\Api\V1\Http\Controllers\Journal\JournalMilestoneController::class)
    ->prefix('/journal-milestones')
    ->as('journal.milestone.')
    ->group(function () {
        Route::get('/', 'index');
        Route::post('/', 'store');
        Route::put('/{id}', 'update')->whereNumber('id');
        Route::delete('/{id}', 'destroy')->whereNumber('id');
    });

// Journal
Route::controller(\App\Api\V1\Http\Controllers\Journal\JournalController::class)
    ->prefix('/journals')
    ->as('journal.')
    ->group(function () {
        Route::get('/', 'index');
        Route::get('/{id}', 'show')->whereNumber('id');
        Route::post('/', 'store');
        Route::post('/update', 'update');
        Route::delete('/{id}', 'delete')->whereNumber('id');
    });
//Quality
Route::controller(\App\Api\V1\Http\Controllers\Quality\QualityController::class)
    ->prefix('/qualities')
    ->as('quality.')
    ->group(function () {
        Route::get('/', 'index');
    });
//Capabilities
Route::controller(\App\Api\V1\Http\Controllers\Capability\CapabilityController::class)
    ->prefix('/capabilities')
    ->as('capability.')
    ->group(function () {
        Route::get('/', 'index');
    });
// pregnancy
Route::controller(\App\Api\V1\Http\Controllers\Pregnancy\PregnancyController::class)
    ->prefix('/pregnancy')
    ->as('pregnancy.')
    ->group(function () {
        Route::get('/', 'index');
        Route::get('/tracking-overview', 'trackingOverview');
        Route::get('/overview', 'trackingOverview');
        Route::get('/{id}', 'show');
        Route::post('/', 'store');
        Route::post('/update', 'update');
        Route::delete('/{id}', 'delete');
    });

// Rating
Route::controller(\App\Api\V1\Http\Controllers\Rating\RatingController::class)
    ->prefix('/ratings')
    ->as('rating.')
    ->group(function () {
        Route::get('/', 'index');
        Route::get('/{id}', 'show')->whereNumber('id');
        Route::get('/{id}/recommendations', 'getRecommendations')->whereNumber('id');
        Route::post('/iq', 'storeIQ');
        Route::post('/eq-aq', 'storeEQAndAQ');
        Route::delete('/{id}', 'delete')->whereNumber('id');
    });

// Rating V2 (IQ V2 với Memo Game)
Route::post('/ratings/iq-v2', [\App\Api\V1\Http\Controllers\Rating\RatingV2Controller::class, 'storeIQV2']);

// Memo Game (cho App User)
Route::controller(\App\Api\V1\Http\Controllers\Memo\MemoGameController::class)
    ->prefix('/memo-game')
    ->as('memoGame.')
    ->group(function () {
        Route::get('/age-configs', 'getAgeConfigs');
        Route::get('/data', 'getGameData');
        Route::get('/guest-data', 'getGuestGameData');
        Route::post('/submit', 'submitGame');
    });

// Memo Personal Best (Thành tích cá nhân)
Route::controller(\App\Api\V1\Http\Controllers\Memo\MemoPersonalBestController::class)
    ->prefix('/memo-game/personal-bests')
    ->as('memoPersonalBest.')
    ->group(function () {
        Route::get('/{child_id}', 'show')->whereNumber('child_id');
    });

// Memo Competitions (Giải đấu)
Route::controller(\App\Api\V1\Http\Controllers\Memo\MemoCompetitionApiController::class)
    ->prefix('/memo-competitions')
    ->as('memoCompetition.')
    ->group(function () {
        Route::get('/', 'index');
        Route::get('/featured', 'featured');
        Route::get('/{id}', 'show')->whereNumber('id');
        Route::post('/{id}/start', 'start')->whereNumber('id');
        Route::post('/{id}/submit-round', 'submitRound')->whereNumber('id');
        Route::post('/{id}/complete', 'complete')->whereNumber('id');
        Route::get('/{id}/leaderboard', 'leaderboard')->whereNumber('id');
    });

// Rating PQ
Route::controller(\App\Api\V1\Http\Controllers\RatingPQ\RatingPQController::class)
    ->prefix('/rating-pqs')
    ->as('ratingPQ.')
    ->group(function () {
        Route::get('/', 'index');
        Route::get('/endurance-stats', 'getMonthlyEnduranceStats');
        Route::get('/lasted', 'getOverallStats');
        Route::get('/{id}', 'show')->whereNumber('id');
        Route::post('/', 'store');
        Route::put('/', 'update');
        Route::delete('/{id}', 'delete')->whereNumber('id');
    });

// ChildEvaluation
Route::controller(\App\Api\V1\Http\Controllers\ChildEvaluation\ChildEvaluationController::class)
    ->prefix('/child-evaluations')
    ->as('childEvaluation.')
    ->group(function () {
        Route::get('/', 'index');
        Route::get('/info', 'findByClassGrade');
        Route::put('/', 'update');
        Route::get('/summary', 'summary');
        Route::post('/{id}/attachments', 'uploadAttachments')->whereNumber('id');
        Route::delete('/{id}/attachments/{attachmentId}', 'deleteAttachment')->whereNumber('id')->whereNumber('attachmentId');
        Route::patch('/{id}/attachments/order', 'reorderAttachments')->whereNumber('id');
        Route::get('/attachments/{attachmentId}/file', 'getAttachmentFile')
            ->name('attachments.file')
            ->middleware('signed')
            ->withoutMiddleware([\App\Api\V1\Http\Middleware\CheckAccessTokenApi::class, 'auth:api']);
    });

// Vaccination Schedule
Route::controller(\App\Api\V1\Http\Controllers\VaccinationSchedule\VaccinationScheduleController::class)
    ->prefix('/vaccination-schedule')
    ->as('vaccinationSchedule.')
    ->group(function () {
        Route::get('/', 'index');
        Route::get('/{id}', 'show');
        Route::post('/', 'store');
        Route::post('/initialize', 'initialize');
        Route::post('/update', 'update');
        Route::delete('/{id}', 'delete');
    });


// Education Lessons (5 Pillars)
Route::controller(\App\Api\V1\Http\Controllers\Lesson\LessonController::class)
    ->prefix('/lessons')
    ->as('lesson.')
    ->group(function () {
        Route::get('/age-groups', 'getAgeGroups');
        Route::get('/pillars', 'getPillars');
        Route::get('/categories', 'getCategories');
        Route::get('/list', 'getList');
        Route::get('/{id}', 'show')->whereNumber('id');
        Route::post('/{id}/view', 'incrementView')->whereNumber('id')->middleware('throttle:30,1');
        Route::get('/{id}/difficulty-stats', 'getDifficultyStats')->whereNumber('id');
        Route::post('/{id}/difficulty-rating', 'rateDifficulty')->whereNumber('id')->middleware(['auth:api', 'throttle:30,1']);
    });

// Backward-compatible Video Education endpoints (forwarded to LessonController)
Route::controller(\App\Api\V1\Http\Controllers\Lesson\LessonController::class)
    ->prefix('/videos')
    ->as('video.')
    ->group(function () {
        Route::get('/age-groups', 'getAgeGroups');
        Route::get('/categories', 'getCategories');
        Route::get('/list', 'getList');
        Route::get('/{id}', 'show')->whereNumber('id');
        Route::post('/{id}/view', 'incrementView')->whereNumber('id')->middleware('throttle:30,1');
    });

// Exercise
Route::controller(\App\Api\V1\Http\Controllers\Exercise\ExerciseController::class)
    ->prefix('/exercises')
    ->as('exercise.')
    ->group(function () {
        Route::get('/', 'index');
        Route::get('/detail/{id}', 'detail');
        Route::get('/categories', 'getCategories');
        Route::get('/education/list', 'getEducationList');
        Route::get('/education/{id}', 'getEducationDetail');
        Route::post('/{id}/practice', 'incrementPractice');
    });

//***** -- Clinic -- ******* //
Route::controller(App\Api\V1\Http\Controllers\Clinic\ClinicController::class)
    ->prefix('/clinics')
    ->as('clinic.')
    ->group(function () {
        Route::get('/search', 'search');
        Route::get('/types', 'index');
    });

//***** -- Address -- ******* //
Route::controller(App\Api\V1\Http\Controllers\Address\AddressController::class)
    ->prefix('/address')
    ->as('clinic.')
    ->group(function () {
        Route::get('/provinces', 'getProvinces');
    });

//***** -- Bank -- ******* //
Route::controller(\App\Api\V1\Http\Controllers\Bank\BankController::class)
    ->prefix('/banks')
    ->as('bank.')
    ->group(function () {
        Route::get('/', 'index');
    });


//***** -- Question -- ******* //
Route::controller(\App\Api\V1\Http\Controllers\Question\QuestionController::class)
    ->prefix('/questions')
    ->as('question.')
    ->group(function () {
        Route::get('/', 'index');
    });

//***** -- Quiz -- ******* //
Route::controller(\App\Api\V1\Http\Controllers\Quiz\QuizController::class)
    ->prefix('/quizzes')
    ->as('quiz.')
    ->group(function () {
        Route::get('/iq', 'getListIQ');
        Route::get('/eq', 'getRandomEQ');
        Route::get('/', 'getListAQAndEQ');
    });

//***** -- BMI -- ******* //
Route::controller(\App\Api\V1\Http\Controllers\BMI\BMIController::class)
    ->prefix('/bmis')
    ->as('bmi.')
    ->group(function () {
        Route::get('/', 'index');
    });

//***** -- Post -- ******* //
Route::controller(\App\Api\V1\Http\Controllers\Post\PostController::class)
    ->prefix('/posts')
    ->as('post.')
    ->group(function () {
        Route::get('/', 'index');
        Route::get('/{id}', 'show');
    });

//***** -- Knowledge (Kiến thức chăm con) -- ******* //
Route::controller(\App\Api\V1\Http\Controllers\Knowledge\KnowledgeController::class)
    ->prefix('/knowledge')
    ->as('knowledge.')
    ->group(function () {
        Route::get('/overview', 'overview');
        Route::get('/categories', 'categories');
        Route::get('/posts', 'posts');
        Route::get('/posts/{id}', 'show');
    });

//***** -- Slider -- ******* //
Route::controller(\App\Api\V1\Http\Controllers\Slider\SliderController::class)
    ->prefix('/sliders')
    ->as('slider.')
    ->group(function () {
        Route::get('/', 'index');
        Route::get('/{id}', 'show');
    });


//***** -- Setting -- ******* //
Route::controller(App\Api\V1\Http\Controllers\Setting\SettingController::class)
    ->prefix('/settings')
    ->as('setting.')
    ->group(function () {
        Route::get('/general', 'general');
        Route::get('/system', 'system');
        Route::get('/affiliate-terms', 'affiliateTerms');
    });

//***** -- App Features (admin bật/tắt chức năng) -- ******* //
Route::get('/app-features', [\App\Api\V1\Http\Controllers\AppFeature\AppFeatureController::class, 'index'])
    ->name('app-feature.index');

//***** -- Introduction (Giới thiệu nền tảng & Thương hiệu) -- ******* //
Route::controller(\App\Api\V1\Http\Controllers\Introduction\IntroductionController::class)
    ->prefix('/introductions')
    ->as('introduction.')
    ->group(function () {
        Route::get('/', 'index');
        Route::get('/{id}', 'show');
    });

//***** -- Expert Corner (Góc Chuyên Gia & Lời khuyên Y khoa) -- ******* //
Route::controller(\App\Api\V1\Http\Controllers\ExpertCorner\ExpertCornerController::class)
    ->prefix('/expert-corner')
    ->as('expert_corner.')
    ->group(function () {
        Route::get('/overview', 'overview');
        Route::get('/categories', 'categories');
        Route::get('/posts', 'posts');
        Route::get('/posts/{id}', 'show');
        Route::get('/experts', 'experts');
        Route::get('/experts/{id}', 'expertDetail');
    });

//***** -- Product -- ******* //
Route::controller(\App\Api\V1\Http\Controllers\Product\ProductController::class)
    ->prefix('/products')
    ->as('product.')
    ->group(function () {
        Route::get('/', 'index');
        Route::get('/{id}', 'show');
    });

//***** -- Height Prediction -- ******* //
Route::controller(\App\Api\V1\Http\Controllers\HeightPrediction\HeightPredictionController::class)
    ->prefix('/height-prediction')
    ->as('height-prediction.')
    ->group(function () {
        Route::get('/', 'index');
        Route::get('/chart', 'chart');
    });

//***** -- Guide -- ******* //
Route::controller(\App\Api\V1\Http\Controllers\Guide\GuideController::class)
    ->prefix('/guides')
    ->as('guide.')
    ->group(function () {
        Route::get('/', 'index');
        Route::get('/{id}', 'show');
    });

//***** -- Product_catalog -- ******* //
Route::controller(\App\Api\V1\Http\Controllers\ProductCatalog\ProductCatalogController::class)
    ->prefix('/product-catalogs')
    ->as('productCatalog.')
    ->group(function () {
        Route::get('/', 'index');
    });

//***** -- Brand -- ******* //
Route::controller(\App\Api\V1\Http\Controllers\Brand\BrandController::class)
    ->prefix('/brands')
    ->as('brand.')
    ->group(function () {
        Route::get('/', 'index');
    });

//***** -- App Versions -- ******* //
Route::controller(App\Api\V1\Http\Controllers\AppVersion\AppVersionController::class)
    ->prefix('/app-versions')
    ->as('appVersion.')
    ->group(function () {
        Route::get('/check', 'check');
    });

//***** -- Feature Usage Tracking -- ******* //
Route::controller(\App\Api\V1\Http\Controllers\Tracking\TrackingController::class)
    ->prefix('/tracking')
    ->as('tracking.')
    ->group(function () {
        Route::post('/feature-usage', 'logFeatureUsage');
        Route::post('/app-session', 'logAppSession')->middleware(['auth:api', 'throttle:30,1']);
    });

// Form Đánh Giá Chăm Con 360 - Chia sẻ trải nghiệm & Nhận ưu đãi VIP + Góp ý nhanh 2 nhánh
Route::controller(\App\Api\V1\Http\Controllers\AppFeedback\AppFeedbackController::class)
    ->prefix('/app-feedbacks')
    ->as('app_feedback.')
    ->group(function () {
        Route::post('/quick', 'storeQuick')->middleware('throttle:10,1');
        Route::middleware('auth:api')->group(function () {
            Route::get('/my-status', 'myStatus');
            Route::post('/', 'store');
        });
    });

//***** -- Parent Rank -- ******* //
Route::controller(\App\Api\V1\Http\Controllers\ParentRank\ParentRankController::class)
    ->prefix('/parent-rank')
    ->as('parentRank.')
    ->group(function () {
        Route::get('/me', 'me');
        Route::get('/history', 'history');
        Route::get('/tiers', 'tiers');
    });

Route::fallback(function () {
    return response()->json([
        'status' => 404,
        'message' => __('Không tìm thấy đường dẫn.')
    ], 404);
});


