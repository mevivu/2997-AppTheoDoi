<?php

use App\Admin\Http\Controllers\Pwa\PwaController;
use App\Admin\Http\Controllers\Transaction\TransactionController;
use Illuminate\Support\Facades\Route;

// PWA routes
Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('manifest');
Route::get('/sw.js', [PwaController::class, 'serviceWorker'])->name('service-worker');
Route::get('/offline', [PwaController::class, 'offline'])->name('offline');

Route::get('/', [App\Admin\Http\Controllers\Home\HomeController::class, 'index']);

// login
Route::controller(App\Admin\Http\Controllers\Auth\LoginController::class)
    ->middleware('guest:admin')
    ->prefix('/login')
    ->as('login.')
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'login')->name('post');
    });

Route::group(['middleware' => 'admin.auth.admin:admin'], function () {

    Route::get('/thong-ke-firebase', [App\Admin\Http\Controllers\FirebaseReport\FirebaseReportController::class, 'index'])->name('firebase.report');

    // Thống kê thiết bị (Hệ điều hành Android vs iOS)
    Route::controller(\App\Admin\Http\Controllers\DeviceStatistics\DeviceStatisticsController::class)
        ->prefix('/thong-ke-thiet-bi')
        ->as('device.statistics.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
        });

    // Thống kê chức năng (Đánh giá toàn diện & Tiện ích)
    Route::controller(\App\Admin\Http\Controllers\FeatureStatistics\FeatureStatisticsController::class)
        ->prefix('/thong-ke-chuc-nang')
        ->as('feature.statistics.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/export', 'export')->name('export');
        });

    // Thống kê Doanh thu Đối tác (Affiliate Leaderboard & Charts)
    Route::controller(\App\Admin\Http\Controllers\Affiliate\AffiliateStatisticsController::class)
        ->prefix('/thong-ke-doi-tac')
        ->as('affiliate.statistics.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/partner-details/{id}', 'partnerDetails')->name('partner.details');
            Route::post('/sync-ranks', 'syncRanks')->name('sync');
        });

    //WeightHeight
    Route::controller(\App\Admin\Http\Controllers\ProductCatalog\ProductCatalogController::class)
        ->prefix('/product_catalog')
        ->as('category.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createProductCatalog', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
            });
            Route::group(["middleware" => ['permission:viewProductCatalog', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/edit/{id}', 'edit')->name('edit');
            });
            Route::group(['middleware' => ['permission:updateProductCatalog', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });
            Route::group(['middleware' => ['permission:deleteProductCatalog', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });

    Route::controller(\App\Admin\Http\Controllers\Address\AddressController::class)
        ->prefix('/address')
        ->as('address.')
        ->group(function () {
            Route::group(['middleware' => ['auth:admin']], function () {
                Route::get('/export-province', 'exportProvince')->name('exportProvince');
                Route::get('/export-ward', 'exportWard')->name('exportWard');
            });
        });

    // Develop Guide
    Route::controller(\App\Admin\Http\Controllers\Develop\DevelopController::class)
        ->prefix('/develop')
        ->as('develop.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createDevelopGuide', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
            });
            Route::group(["middleware" => ['permission:viewDevelopGuide', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/edit/{id}', 'edit')->name('edit');
                Route::get('/{developGuideId}/steps', 'getStepsByDevelopGuideId')->name('steps');
            });
            Route::group(['middleware' => ['permission:updateDevelopGuide', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });
            Route::group(['middleware' => ['permission:deleteDevelopGuide', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });

    //Step
    Route::controller(\App\Admin\Http\Controllers\Step\StepController::class)
        ->prefix('/steps')
        ->as('step.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createDevelopGuide', 'auth:admin']], function () {
                Route::get('/{developGuideId}/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
            });
            Route::group(["middleware" => ['permission:viewDevelopGuide', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/edit/{id}', 'edit')->name('edit');
            });
            Route::group(['middleware' => ['permission:updateDevelopGuide', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });
            Route::group(['middleware' => ['permission:deleteDevelopGuide', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });

    //Guide
    Route::controller(\App\Admin\Http\Controllers\Guide\GuideController::class)
        ->prefix('/guides')
        ->as('guide.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createGuide', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
            });
            Route::group(["middleware" => ['permission:viewGuide', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/edit/{id}', 'edit')->name('edit');

            });
            Route::group(['middleware' => ['permission:updateGuide', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });
            Route::group(['middleware' => ['permission:deleteGuide', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });

    //RatingPQ
    Route::controller(\App\Admin\Http\Controllers\RatingPQ\RatingPQController::class)
        ->prefix('/rating-pqs')
        ->as('ratingPQ.')
        ->group(function () {

            Route::group(["middleware" => ['permission:viewRatingPQ', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
            });

            Route::group(['middleware' => ['permission:deletePQ', 'auth:admin']], function () {
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });

        });

    //IQ Wechsler Norms
    Route::controller(\App\Admin\Http\Controllers\IqNorm\IqNormController::class)
        ->prefix('/iq-norms')
        ->as('iq_norm.')
        ->group(function () {
            Route::group(['middleware' => ['permission:viewIQ', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/store', 'store')->name('store');
                Route::get('/edit/{id}', 'edit')->name('edit');
                Route::put('/update', 'update')->name('update');
                Route::delete('/delete/{id}', 'delete')->name('delete');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
                Route::post('/recalculate', 'recalculate')->name('recalculate');
            });
        });

    //Rating
    Route::controller(\App\Admin\Http\Controllers\Rating\RatingController::class)
        ->prefix('/ratings')
        ->as('rating.')
        ->group(function () {

            Route::group(["middleware" => ['permission:viewEQ', 'auth:admin']], function () {
                Route::get('/eqs', 'eq')->name('eq');
                Route::get('/iqs', 'iq')->name('iq');
                Route::get('/aqs', 'aq')->name('aq');
            });

            Route::group(['middleware' => ['permission:deleteEQAQIQ', 'auth:admin']], function () {
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });

        });

    //Exercises
    Route::controller(App\Admin\Http\Controllers\Exercise\ExerciseController::class)
        ->prefix('/exercises')
        ->as('exercise.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createExercise', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewExercise', 'auth:admin']], function () {
                Route::get('/physical', 'physical')->name('physical');
                Route::get('/power', 'power')->name('power');
                Route::get('/edit/{id}', 'edit')->name('edit');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });

            Route::group(['middleware' => ['permission:updateExercise', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
            });

            Route::group(['middleware' => ['permission:deleteExercise', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });

    // Age Groups
    Route::controller(\App\Admin\Http\Controllers\AgeGroup\AgeGroupController::class)
        ->prefix('/age-groups')
        ->as('age_group.')
        ->group(function () {
            Route::group(['middleware' => ['permission:viewAgeGroup', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/edit/{id}', 'edit')->name('edit');
            });
            Route::group(['middleware' => ['permission:createAgeGroup', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:updateAgeGroup', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });
            Route::group(['middleware' => ['permission:deleteAgeGroup', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });

    // Lesson Categories
    Route::controller(\App\Admin\Http\Controllers\LessonCategory\LessonCategoryController::class)
        ->prefix('/lesson-categories')
        ->as('lesson_category.')
        ->group(function () {
            Route::group(['middleware' => ['permission:viewLessonCategory', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/edit/{id}', 'edit')->name('edit');
            });
            Route::group(['middleware' => ['auth:admin']], function () {
                Route::get('/get-keys', 'getKeysByPillar')->name('get_keys');
                Route::get('/get-categories', 'getCategoriesByFilter')->name('get_categories');
            });
            Route::group(['middleware' => ['permission:createLessonCategory', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::get('/create', 'create');
                Route::post('/add', 'store')->name('store');
                Route::post('/create', 'store');
            });
            Route::group(['middleware' => ['permission:updateLessonCategory', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });
            Route::group(['middleware' => ['permission:deleteLessonCategory', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });

    // Lessons
    Route::controller(\App\Admin\Http\Controllers\Lesson\LessonController::class)
        ->prefix('/lessons')
        ->as('lesson.')
        ->group(function () {
            Route::group(['middleware' => ['permission:viewLesson', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/edit/{id}', 'edit')->name('edit');
            });
            Route::group(['middleware' => ['auth:admin']], function () {
                Route::get('/fetch-youtube-info', 'fetchYouTubeInfo')->name('fetch_youtube_info');
                Route::post('/upload-r2-video', 'uploadR2Video')->name('upload_r2_video');
            });
            Route::group(['middleware' => ['permission:createLesson', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::get('/create', 'create');
                Route::post('/add', 'store')->name('store');
                Route::post('/create', 'store');
            });
            Route::group(['middleware' => ['permission:updateLesson', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });
            Route::group(['middleware' => ['permission:deleteLesson', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });

    // Lesson Ratings
    Route::controller(\App\Admin\Http\Controllers\Lesson\LessonRatingController::class)
        ->prefix('/lesson-ratings')
        ->as('lesson_rating.')
        ->group(function () {
            Route::group(['middleware' => ['permission:viewLesson', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/detail/{id}', 'detail')->name('detail');
            });
        });

    // Videos
    Route::controller(\App\Admin\Http\Controllers\Video\VideoController::class)
        ->prefix('/videos')
        ->as('video.')
        ->group(function () {
            Route::group(['middleware' => ['permission:viewVideo', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/edit/{id}', 'edit')->name('edit');
            });
            Route::group(['middleware' => ['auth:admin']], function () {
                Route::get('/fetch-youtube-info', 'fetchYouTubeInfo')->name('fetch_youtube_info');
            });
            Route::group(['middleware' => ['permission:createVideo', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:updateVideo', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });
            Route::group(['middleware' => ['permission:deleteVideo', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });

    // Exercise Categories
    Route::controller(\App\Admin\Http\Controllers\ExerciseCategory\ExerciseCategoryController::class)
        ->prefix('/exercise-categories')
        ->as('exercise_category.')
        ->group(function () {
            Route::group(['middleware' => ['permission:viewExerciseCategory', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/edit/{id}', 'edit')->name('edit');
            });
            Route::group(['middleware' => ['permission:createExerciseCategory', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:updateExerciseCategory', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });
            Route::group(['middleware' => ['permission:deleteExerciseCategory', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });

    //Classes
    Route::controller(\App\Admin\Http\Controllers\Classes\ClassesController::class)
        ->prefix('/lop')
        ->as('classes.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createClasses', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewClasses', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/edit/{id}', 'edit')->name('edit');
            });
            Route::group(['middleware' => ['permission:updateClasses', 'auth:admin']], function () {
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
                Route::put('/edit', 'update')->name('update');
            });
            Route::group(['middleware' => ['permission:deleteClasses', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });
    //WeightHeight
    Route::controller(\App\Admin\Http\Controllers\WeightHeightWho\WeightHeightWhoController::class)
        ->prefix('/weight-height-who')
        ->as('weight-height-who.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createHeightWeight', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
            });
            Route::group(["middleware" => ['permission:viewHeightWeight', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::post('/import', 'import')->name('import');
                Route::get('/export', 'export')->name('export');
                Route::get('/edit/{id}', 'edit')->name('edit');
            });
            Route::group(['middleware' => ['permission:updateHeightWeight', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });
            Route::group(['middleware' => ['permission:deleteHeightWeight', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });
    //Bmi
    Route::controller(App\Admin\Http\Controllers\Bmi\BmiController::class)
        ->prefix('/bmi')
        ->as('bmi.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createBMI', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewBMI', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::post('/import', 'import')->name('import');
                Route::get('/export', 'export')->name('export');
                Route::get('/edit/{id}', 'edit')->name('edit');
            });

            Route::group(['middleware' => ['permission:updateBMI', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });

            Route::group(['middleware' => ['permission:deleteBMI', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });

    //Package
    Route::controller(App\Admin\Http\Controllers\Package\PackageController::class)
        ->prefix('/packages')
        ->as('package.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createPackage', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewPackage', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/edit/{id}', 'edit')->name('edit');
            });

            Route::group(['middleware' => ['permission:updatePackage', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });

            Route::group(['middleware' => ['permission:deletePackage', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });

    //Bmi
    Route::controller(App\Admin\Http\Controllers\VaccinationSchedule\VaccinationScheduleController::class)
        ->prefix('/vaccination-schedule')
        ->as('vaccination.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createVaccinationSchedule', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::get('/add-admin', 'create-admin')->name('create-admin');
                Route::post('/add', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewVaccinationSchedule', 'auth:admin']], function () {
                Route::get('/user', 'user')->name('user');
                Route::get('/admin', 'admin')->name('admin');
                Route::get('/edit/{id}', 'edit')->name('edit');
            });

            Route::group(['middleware' => ['permission:updateVaccinationSchedule', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });

            Route::group(['middleware' => ['permission:deleteVaccinationSchedule', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });

    //Question group
    Route::controller(App\Admin\Http\Controllers\QuestionGroup\QuestionGroupController::class)
        ->prefix('/question-group')
        ->as('question-group.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createQuestionGroup', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewQuestionGroup', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/edit/{id}', 'edit')->name('edit');
            });

            Route::group(['middleware' => ['permission:updateQuestionGroup', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });

            Route::group(['middleware' => ['permission:deleteQuestionGroup', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });

    //Question
    Route::controller(App\Admin\Http\Controllers\Question\QuestionController::class)
        ->prefix('/question')
        ->as('question.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createQuestionGroup', 'auth:admin']], function () {
                Route::get('/add/iq', 'createIq')->name('createIq');
                Route::get('/add/aq', 'createAq')->name('createAq');
                Route::get('/add/eq', 'createEq')->name('createEq');

                Route::post('/add/iq', 'storeIq')->name('storeIq');
                Route::post('/add/aq-eq', 'storeEqAq')->name('storeAqEq');
            });

            Route::group(['middleware' => ['permission:viewQuestionGroup', 'auth:admin']], function () {
                Route::get('/iq', 'iq')->name('iq');
                Route::get('/aq', 'aq')->name('aq');
                Route::get('/eq', 'eq')->name('eq');

                Route::get('/edit/iq/{id}', 'editIq')->name('editIq');
                Route::get('/edit/eq-aq/{id}', 'editEqAq')->name('editEqAq');
                Route::get('/search', 'getQuestionsByType')->name('type');
                Route::post('/questions/by-ids', 'getQuestionsByIds')->name('by-ids');

            });

            Route::group(['middleware' => ['permission:updateQuestionGroup', 'auth:admin']], function () {
                Route::put('/edit/iq', 'updateIq')->name('updateIq');
                Route::put('/edit/aq-eq', 'updateEqAq')->name('updateAqEq');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
                Route::post('/quick-update-group', 'quickUpdateGroup')->name('quickUpdateGroup');
            });

            Route::group(['middleware' => ['permission:deleteQuestionGroup', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });
    //pregnancy
    Route::controller(\App\Admin\Http\Controllers\Pregnancy\PregnancyController::class)
        ->prefix('/thai-ki')
        ->as('pregnancy.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createPregnancy', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewPregnancy', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/edit/{id}', 'edit')->name('edit');
            });
            Route::group(['middleware' => ['permission:updatePregnancy', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });
            Route::group(['middleware' => ['permission:deletePregnancy', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });
    //Transaction
    Route::controller(TransactionController::class)
        ->prefix('/giao-dich')
        ->as('transaction.')
        ->group(function () {
            Route::group(['middleware' => ['permission:viewTransaction', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/rut-tien', 'withdraw')->name('withdraw');
                Route::post('/approve-withdraw/{id}', 'approveWithdraw')->name('approveWithdraw');
                Route::post('/reject-withdraw/{id}', 'rejectWithdraw')->name('rejectWithdraw');
            });
        });
    // KYC CCCD Approval
    Route::controller(\App\Admin\Http\Controllers\User\KycApprovalController::class)
        ->prefix('/giao-dich/duyet-cccd')
        ->as('kyc.')
        ->group(function () {
            Route::group(['middleware' => ['permission:viewTransaction', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::post('/approve/{id}', 'approve')->name('approve');
                Route::post('/reject/{id}', 'reject')->name('reject');
            });
        });
    //Quiz (IQ)
    Route::controller(\App\Admin\Http\Controllers\Quiz\QuizController::class)
        ->prefix('/bai-kiem-tra')
        ->as('quiz.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createQuiz', 'auth:admin']], function () {
                Route::get('/add/iq', 'createIq')->name('createIq');
                Route::post('/add-iq', 'storeIQ')->name('storeIQ');
            });
            Route::group(['middleware' => ['permission:viewQuiz', 'auth:admin']], function () {
                Route::get('/iq', 'iq')->name('iq');
                Route::get('/edit/{id}', 'edit')->name('edit');
            });
            Route::group(['middleware' => ['permission:updateQuiz', 'auth:admin']], function () {
                Route::put('/edit-iq', 'updateIQ')->name('updateIQ');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });
            Route::group(['middleware' => ['permission:deleteQuiz', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });
    //Journals
    Route::controller(\App\Admin\Http\Controllers\Journal\JournalController::class)
        ->prefix('/nhat-ky')
        ->as('journal.')
        ->group(function () {
            Route::group(['middleware' => ['permission:CreateJournal', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewJournal', 'auth:admin']], function () {
                Route::get('/prescription', 'prescription')->name('prescription');
                Route::get('/moment', 'moment')->name('moment');
                Route::get('/edit/{id}', 'edit')->name('edit');
            });
            Route::group(['middleware' => ['permission:updateJournal', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
            });
            Route::group(['middleware' => ['permission:deleteJournal', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });
    //Journal Milestones
    Route::controller(\App\Admin\Http\Controllers\Journal\JournalMilestoneController::class)
        ->prefix('/cot-moc-nhat-ky')
        ->as('journal_milestone.')
        ->group(function () {
            Route::group(['middleware' => ['permission:viewJournalMilestone', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/nguoi-dung', 'user')->name('user');
                Route::get('/edit/{id}', 'edit')->name('edit');
            });
            Route::group(['middleware' => ['permission:createJournalMilestone', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:updateJournalMilestone', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
            });
            Route::group(['middleware' => ['permission:deleteJournalMilestone', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });
    //Notification
    Route::controller(App\Admin\Http\Controllers\Notification\NotificationController::class)
        ->prefix('/thong-bao')
        ->as('notification.')
        ->group(function () {
            Route::get('/not-read-admin', 'getNotificationsForAdmin')->name('getNotificationAdmin');
            Route::post('/status', 'updateStatus')->name('status');
            Route::post('/update-device-token', 'updateDeviceToken')->name('updateDeviceToken');


            Route::group(['middleware' => ['permission:createNotification', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
                Route::get('/download-template', 'downloadTemplate')->name('downloadTemplate');
            });
            Route::group(['middleware' => ['permission:viewNotification', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/by-user', 'getNotificationByUser')->name('user');
                Route::get('/by-package', 'getNotificationByPackage')->name('package');
                Route::get('/edit/{id}', 'edit')->name('edit');
                Route::post('/multiple', 'actionMultipleRecode')->name('multiple');
            });

            Route::group(['middleware' => ['permission:updateNotification', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
            });

            Route::group(['middleware' => ['permission:deleteNotification', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });

    //Clinic Type
    Route::controller(App\Admin\Http\Controllers\ClinicType\ClinicTypeController::class)
        ->prefix('/clinic-types')
        ->as('clinicType.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createClinicType', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewClinicType', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/edit/{id}', 'edit')->name('edit');
            });

            Route::group(['middleware' => ['permission:updateClinicType', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });

            Route::group(['middleware' => ['permission:deleteClinicType', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });


    //Clinic
    Route::controller(App\Admin\Http\Controllers\Clinic\ClinicController::class)
        ->prefix('/clinics')
        ->as('clinic.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createClinic', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewClinic', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/export-template', 'exportTemplate')->name('exportTemplate');
                Route::get('/edit/{id}', 'edit')->name('edit');
                Route::post('/import', 'import')->name('import');
            });

            Route::group(['middleware' => ['permission:updateClinic', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });

            Route::group(['middleware' => ['permission:deleteClinic', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });

    //Support
    Route::controller(App\Admin\Http\Controllers\Support\SupportController::class)
        ->prefix('/supports')
        ->as('support.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createSupport', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewSupport', 'auth:admin']], function () {
                Route::get('/help-center', 'helpCenter')->name('help-center');
                Route::get('/guide', 'guide')->name('guide');
                Route::get('/edit/{id}', 'edit')->name('edit');
            });

            Route::group(['middleware' => ['permission:updateSupport', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });

            Route::group(['middleware' => ['permission:deleteSupport', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });
    //vaccinationType
    Route::controller(\App\Admin\Http\Controllers\VaccinationType\VaccinationTypeController::class)
        ->prefix('/loai-tiem-chung')
        ->as('vaccinationType.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createTypeVaccination', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewTypeVaccination', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/edit/{id}', 'edit')->name('edit');
            });
            Route::group(['middleware' => ['permission:updateTypeVaccination', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });
            Route::group(['middleware' => ['permission:deleteTypeVaccination', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });
    //Quality
    Route::controller(App\Admin\Http\Controllers\Quality\QualityController::class)
        ->prefix('/pham-chat')
        ->as('quality.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createQuality', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewQuality', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/edit/{id}', 'edit')->name('edit');
            });

            Route::group(['middleware' => ['permission:updateQuality', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });

            Route::group(['middleware' => ['permission:deleteQuality', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });

    //Capabilities
    Route::controller(App\Admin\Http\Controllers\Capability\CapabilityController::class)
        ->prefix('/nang-luc')
        ->as('capability.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createCapability', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewCapability', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/edit/{id}', 'edit')->name('edit');
            });

            Route::group(['middleware' => ['permission:updateCapability', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });

            Route::group(['middleware' => ['permission:deleteCapability', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });

    //Subject
    Route::controller(App\Admin\Http\Controllers\Subject\SubjectController::class)
        ->prefix('/mon-hoc')
        ->as('subject.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createSubject', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewSubject', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/edit/{id}', 'edit')->name('edit');
            });

            Route::group(['middleware' => ['permission:updateSubject', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });

            Route::group(['middleware' => ['permission:deleteSubject', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });

    Route::controller(App\Admin\Http\Controllers\Expected\ExpectedController::class)
        ->prefix('/expected')
        ->as('expected.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createExpected', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewExpected', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/edit/{id}', 'edit')->name('edit');
            });

            Route::group(['middleware' => ['permission:updateExpected', 'auth:admin']], function () {
                Route::put('/edit', 'update')->name('update');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });

            Route::group(['middleware' => ['permission:deleteExpected', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });


    //***** -- Module -- ******* //
    Route::prefix('/module')->as('module.')->group(function () {
        Route::controller(App\Admin\Http\Controllers\Module\ModuleController::class)->group(function () {
            Route::get('/them', 'create')->name('create');
            Route::get('/', 'index')->name('index');
            Route::get('/summary', 'summary')->name('summary');
            Route::get('/sua/{id}', 'edit')->name('edit');
            Route::put('/sua', 'update')->name('update');
            Route::post('/them', 'store')->name('store');
            Route::post('/multiple', 'actionMultipleRecord')->name('multiple');
            Route::delete('/xoa/{id}', 'delete')->name('delete');
        });
    });
    //***** -- Module -- ******* //

    //***** -- Permission -- ******* //
    Route::prefix('/quyen')->as('permission.')->group(function () {
        Route::controller(App\Admin\Http\Controllers\Permission\PermissionController::class)->group(function () {
            Route::get('/them', 'create')->name('create');
            Route::get('/', 'index')->name('index');
            Route::get('/sua/{id}', 'edit')->name('edit');
            Route::put('/sua', 'update')->name('update');
            Route::post('/them', 'store')->name('store');
            Route::post('/multiple', 'actionMultipleRecord')->name('multiple');
            Route::delete('/xoa/{id}', 'delete')->name('delete');
        });
    });
    //***** -- Permission -- ******* //

    //***** -- Role -- ******* //
    Route::prefix('/vai-tro')->as('role.')->group(function () {
        Route::controller(App\Admin\Http\Controllers\Role\RoleController::class)->group(function () {

            Route::group(['middleware' => ['permission:createRole', 'auth:admin']], function () {
                Route::get('/them', 'create')->name('create');
                Route::post('/them', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewRole', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/sua/{id}', 'edit')->name('edit');
            });

            Route::group(['middleware' => ['permission:updateRole', 'auth:admin']], function () {
                Route::put('/sua', 'update')->name('update');
            });

            Route::group(['middleware' => ['permission:deleteRole', 'auth:admin']], function () {
                Route::delete('/xoa/{id}', 'delete')->name('delete');
            });
        });
    });
    //***** -- Role -- ******* //

    //Settings
    Route::controller(App\Admin\Http\Controllers\Setting\SettingController::class)
        ->prefix('/cai-dat')
        ->as('setting.')
        ->group(function () {
            Route::group(['middleware' => ['permission:settingGeneral', 'auth:admin']], function () {
                Route::get('/general', 'general')->name('general');
                Route::get('/evaluation', 'evaluation')->name('evaluation');
                Route::get('/systems', 'system')->name('system');
                Route::get('/affiliate', 'affiliate')->name('affiliate');
                Route::get('/parent-rank', 'parentRank')->name('parent_rank');
            });

            Route::get('/user-shopping', 'userShopping')->name('user_shopping');
            Route::put('/update', 'update')->name('update');
            Route::post('/upload-video', 'uploadVideo')->name('upload_video');
        });


    //user
    Route::prefix('/thanh-vien')->as('user.')->group(function () {
        Route::controller(App\Admin\Http\Controllers\User\UserController::class)->group(function () {
            Route::group(['middleware' => ['permission:createUser', 'auth:admin']], function () {
                Route::get('/them', 'create')->name('create');
                Route::post('/them', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewUser', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/{id}/history', 'history')->name('history');
                Route::get('/sua/{id}', 'edit')->name('edit');
                Route::post('/multiple', 'actionMultipleRecode')->name('multiple');
            });

            Route::group(['middleware' => ['permission:updateUser', 'auth:admin']], function () {
                Route::put('/sua', 'update')->name('update');
                Route::post('/clear-normal-tokens', 'clearNormalTokens')->name('clearNormalTokens');
                Route::post('/{userId}/devices/{deviceId}/revoke', 'revokeDevice')->name('device.revoke');
                Route::post('/{userId}/devices/revoke-all', 'revokeAllDevices')->name('device.revokeAll');
                Route::post('/nap-tien', 'deposit')->name('deposit');
                Route::post('/rut-tien', 'withdraw')->name('withdraw');
            });

            Route::group(['middleware' => ['permission:deleteUser', 'auth:admin']], function () {
                Route::delete('/xoa/{id}', 'delete')->name('delete');
                Route::delete('/xoa-vinh-vien/{id}', 'forceDelete')->name('forceDelete');
            });
        });
    });

    //sliders
    Route::prefix('/sliders')->as('slider.')->group(function () {
        Route::controller(App\Admin\Http\Controllers\Slider\SliderItemController::class)
            ->as('item.')
            ->group(function () {
                Route::get('/{slider_id}/item/them', 'create')->name('create');
                Route::get('/{slider_id}/item', 'index')->name('index');
                Route::get('/item/sua/{id}', 'edit')->name('edit');
                Route::put('/item/sua', 'update')->name('update');
                Route::post('/item/them', 'store')->name('store');
                Route::delete('/{slider_id}/item/xoa/{id}', 'delete')->name('delete');
            });
        Route::controller(App\Admin\Http\Controllers\Slider\SliderController::class)->group(function () {
            Route::group(['middleware' => ['permission:createSlider', 'auth:admin']], function () {
                Route::get('/them', 'create')->name('create');
                Route::post('/them', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewSlider', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/sua/{id}', 'edit')->name('edit');
            });

            Route::group(['middleware' => ['permission:updateSlider', 'auth:admin']], function () {
                Route::put('/sua', 'update')->name('update');
            });

            Route::group(['middleware' => ['permission:deleteSlider', 'auth:admin']], function () {
                Route::delete('/xoa/{id}', 'delete')->name('delete');
            });
        });
    });

    //Post
    Route::prefix('/bai-viet')->as('post.')->group(function () {
        Route::controller(App\Admin\Http\Controllers\Post\PostController::class)->group(function () {

            Route::group(['middleware' => ['permission:createPost', 'auth:admin']], function () {
                Route::get('/them', 'create')->name('create');
                Route::post('/them', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewPost', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/sua/{id}', 'edit')->name('edit');
                Route::post('/multiple', 'actionMultipleRecode')->name('multiple');
            });

            Route::group(['middleware' => ['permission:updatePost', 'auth:admin']], function () {
                Route::put('/sua', 'update')->name('update');
            });

            Route::group(['middleware' => ['permission:deletePost', 'auth:admin']], function () {
                Route::delete('/xoa/{id}', 'delete')->name('delete');
            });
        });
    });

    // Knowledge Post (Kiến thức chăm con)
    Route::prefix('/kien-thuc-cham-con')->as('knowledge_post.')->group(function () {
        Route::controller(App\Admin\Http\Controllers\KnowledgePost\KnowledgePostController::class)->group(function () {
            Route::group(['middleware' => ['permission:createKnowledgePost', 'auth:admin']], function () {
                Route::get('/them', 'create')->name('create');
                Route::post('/them', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewKnowledgePost', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/sua/{id}', 'edit')->name('edit');
                Route::post('/multiple', 'actionMultipleRecode')->name('multiple');
            });
            Route::group(['middleware' => ['permission:updateKnowledgePost', 'auth:admin']], function () {
                Route::put('/sua', 'update')->name('update');
            });
            Route::group(['middleware' => ['permission:deleteKnowledgePost', 'auth:admin']], function () {
                Route::delete('/xoa/{id}', 'delete')->name('delete');
            });
        });
    });

    //Post category
    Route::prefix('/danh-muc-bai-viet')->as('post_category.')->group(function () {
        Route::controller(App\Admin\Http\Controllers\PostCategory\PostCategoryController::class)->group(function () {
            Route::group(['middleware' => ['permission:createPostCategory', 'auth:admin']], function () {
                Route::get('/them', 'create')->name('create');
                Route::post('/them', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewPostCategory', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/sua/{id}', 'edit')->name('edit');
            });

            Route::group(['middleware' => ['permission:updatePostCategory', 'auth:admin']], function () {
                Route::put('/sua', 'update')->name('update');
            });

            Route::group(['middleware' => ['permission:deletePostCategory', 'auth:admin']], function () {
                Route::delete('/xoa/{id}', 'delete')->name('delete');
            });
        });
    });
    //GPA
    Route::controller(\App\Admin\Http\Controllers\GPA\GPAController::class)
        ->prefix('/gpa')
        ->as('gpa.')
        ->group(function () {
            Route::group(['middleware' => ['permission:viewGPA', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
            });
        });

    //children
    Route::prefix('/quan-ly-tre-em')->as('children.')->group(function () {
        Route::controller(App\Admin\Http\Controllers\Children\ChildrenController::class)->group(function () {
            Route::group(['middleware' => ['permission:createChildren', 'auth:admin']], function () {
                Route::get('/them', 'create')->name('create');
                Route::post('/them', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewChildren', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/sua/{id}', 'edit')->name('edit');
                Route::post('/multiple', 'actionMultipleRecode')->name('multiple');
                Route::post('/du-bao-chieu-cao-v2', 'ajaxPredictHeightV2')->name('predictHeightV2');
                Route::post('/chay-phac-do-v2', 'ajaxHeightChartV2')->name('heightChartV2');
                Route::post('/debug-chieu-cao-v2', 'ajaxDebugHeightV2')->name('debugHeightV2');
                Route::post('/debug-the-chat-pq', 'ajaxDebugPQ')->name('debugPQ');
                Route::post('/debug-hoc-ba', 'ajaxDebugReportCard')->name('debugReportCard');
                Route::post('/tinh-lai-hoc-ba', 'ajaxRecalculateReportCard')->name('recalculateReportCard');
            });

            Route::group(['middleware' => ['permission:updateChildren', 'auth:admin']], function () {
                Route::put('/sua', 'update')->name('update');
            });

            Route::group(['middleware' => ['permission:deleteChildren', 'auth:admin']], function () {
                Route::delete('/xoa/{id}', 'delete')->name('delete');
            });
        });
    });

    //admin
    Route::prefix('/quan-tri')->as('admin.')->group(function () {
        Route::controller(App\Admin\Http\Controllers\Admin\AdminController::class)->group(function () {
            Route::group(['middleware' => ['permission:createAdmin', 'auth:admin']], function () {
                Route::get('/them', 'create')->name('create');
                Route::post('/them', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewAdmin', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/sua/{id}', 'edit')->name('edit');
            });

            Route::group(['middleware' => ['permission:updateAdmin', 'auth:admin']], function () {
                Route::put('/sua', 'update')->name('update');
            });

            Route::group(['middleware' => ['permission:deleteAdmin', 'auth:admin']], function () {
                Route::delete('/xoa/{id}', 'delete')->name('delete');
            });
        });
    });

    //ckfinder
    Route::prefix('/quan-ly-file')->as('ckfinder.')->group(function () {
        Route::any('/ket-noi', '\CKSource\CKFinderBridge\Controller\CKFinderController@requestAction')
            ->name('connector');
        Route::any('/duyet', '\CKSource\CKFinderBridge\Controller\CKFinderController@browserAction')
            ->name('browser');
    });

    Route::get('/dashboard', [App\Admin\Http\Controllers\Dashboard\DashboardController::class, 'index'])->name('dashboard');


    //auth
    Route::controller(App\Admin\Http\Controllers\Auth\ProfileController::class)
        ->prefix('/thong-tin-ca-nhan')
        ->as('profile.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::put('/', 'update')->name('update');
        });

    Route::controller(App\Admin\Http\Controllers\Auth\ChangePasswordController::class)
        ->prefix('/mat-khau')
        ->as('password.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::put('/', 'update')->name('update');
        });
    Route::prefix('/tim-kiem')->as('search.')->group(function () {
        Route::prefix('/select')->as('select.')->group(function () {
            Route::get('/user', [App\Admin\Http\Controllers\User\UserSearchSelectController::class, 'selectSearch'])->name('user');
            Route::get('/province', [App\Admin\Http\Controllers\Province\ProvinceSearchSelectController::class, 'selectSearch'])->name('province');
            Route::get('/district', [App\Admin\Http\Controllers\District\DistrictSearchSelectController::class, 'selectSearch'])->name('district');
            Route::get('/ward', [App\Admin\Http\Controllers\Ward\WardSearchSelectController::class, 'selectSearch'])->name('ward');
            Route::get('/clinic-types', [App\Admin\Http\Controllers\ClinicType\ClinicTypeSearchSelectController::class, 'selectSearch'])->name('clinicType');
            Route::get('/children', [\App\Admin\Http\Controllers\Children\ChildrenSelectController::class, 'selectSearch'])->name('children');
            Route::get('/children-born', [\App\Admin\Http\Controllers\Children\ChildrenUnBornSelectController::class, 'selectSearch'])->name('childrenBorn');
            Route::get('/subject', [App\Admin\Http\Controllers\Subject\SubjectSearchSelectController::class, 'selectSearch'])->name('subject');
            Route::get('/classes', [App\Admin\Http\Controllers\Classes\ClassesSearchSelectController::class, 'selectSearch'])->name('classes');
            Route::get('/vaccinationType', [\App\Admin\Http\Controllers\VaccinationType\VaccinationTypeSelectController::class, 'selectSearch'])->name('vaccinationType');
        });
    });

    // Brand
    Route::controller(App\Admin\Http\Controllers\Brand\BrandController::class)
        ->prefix('/brands')
        ->as('brand.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createBrand', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
            });

            Route::group(['middleware' => ['permission:viewBrand', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/edit/{id}', 'edit')->name('edit');
            });

            Route::group(['middleware' => ['permission:updateBrand', 'auth:admin']], function () {
                Route::put('/edit/{id}', 'update')->name('update');
                Route::post('/action-multiple', 'actionMultipleRecords')->name('actionMultiple');
            });

            Route::group(['middleware' => ['permission:deleteBrand', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });

    // Product
    Route::controller(App\Admin\Http\Controllers\Product\ProductController::class)
        ->prefix('/products')
        ->as('product.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createProduct', 'auth:admin']], function () {
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
            });

            Route::group(['middleware' => ['permission:viewProduct', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/edit/{id}', 'edit')->name('edit');
            });

            Route::group(['middleware' => ['permission:updateProduct', 'auth:admin']], function () {
                Route::put('/edit/{id}', 'update')->name('update');
                Route::post('/action-multiple', 'actionMultipleRecords')->name('actionMultiple');
            });

            Route::group(['middleware' => ['permission:deleteProduct', 'auth:admin']], function () {
                Route::delete('/delete/{id}', 'delete')->name('delete');
            });
        });

    // Quản lý chức năng App (bật/tắt theo nền tảng)
    Route::controller(App\Admin\Http\Controllers\AppFeature\AppFeatureController::class)
        ->prefix('/app-features')
        ->as('app-feature.')
        ->middleware(['permission:manageAppFeature', 'auth:admin'])
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/bulk-update', 'bulkUpdate')->name('bulk-update');
            Route::put('/ad-units', 'updateAdUnits')->name('update-ad-units');
            Route::put('/{id}', 'update')->whereNumber('id')->name('update');
        });

    //App Versions
    Route::controller(App\Admin\Http\Controllers\AppVersion\AppVersionController::class)
        ->prefix('/app-versions')
        ->as('app-version.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/edit/{id}', 'edit')->name('edit');
            Route::put('/edit', 'update')->name('update');
        });

    // Memo Game (Trí nhớ)
    Route::prefix('/memo-game')->as('memo-game.')->group(function () {
        // Themes
        Route::controller(App\Admin\Http\Controllers\Memo\MemoThemeController::class)
            ->prefix('/theme')
            ->as('theme.')
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
                Route::get('/edit/{id}', 'edit')->name('edit');
                Route::put('/edit', 'update')->name('update');
                Route::delete('/delete/{id}', 'delete')->name('delete');
                Route::post('/cap-nhat-thu-tu', 'updatePosition')->name('update_position');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });

        // Cards
        Route::controller(App\Admin\Http\Controllers\Memo\MemoCardController::class)
            ->prefix('/card')
            ->as('card.')
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
                Route::get('/bulk-add', 'bulkCreate')->name('bulkCreate');
                Route::post('/bulk-add', 'bulkStore')->name('bulkStore');
                Route::get('/edit/{id}', 'edit')->name('edit');
                Route::put('/edit', 'update')->name('update');
                Route::delete('/delete/{id}', 'delete')->name('delete');
                Route::post('/cap-nhat-thu-tu', 'updatePosition')->name('update_position');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });

        // Age Configs
        Route::controller(App\Admin\Http\Controllers\Memo\MemoAgeConfigController::class)
            ->prefix('/config')
            ->as('config.')
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
                Route::get('/edit/{id}', 'edit')->name('edit');
                Route::put('/edit', 'update')->name('update');
                Route::delete('/delete/{id}', 'delete')->name('delete');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });

        // Ratings
        Route::controller(App\Admin\Http\Controllers\Memo\MemoRatingController::class)
            ->prefix('/rating')
            ->as('rating.')
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/show/{id}', 'show')->name('show');
                Route::delete('/delete/{id}', 'delete')->name('delete');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });

        // Chơi thử Game (Play / Test Mode)
        Route::controller(App\Admin\Http\Controllers\Memo\MemoPlayController::class)
            ->prefix('/play')
            ->as('play.')
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/data', 'getGameData')->name('data');
                Route::post('/submit', 'submitResult')->name('submit');
            });

        // Giải đấu (Competitions)
        Route::controller(App\Admin\Http\Controllers\Memo\MemoCompetitionController::class)
            ->prefix('/competition')
            ->as('competition.')
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/add', 'create')->name('create');
                Route::post('/add', 'store')->name('store');
                Route::get('/edit/{id}', 'edit')->name('edit');
                Route::put('/edit', 'update')->name('update');
                Route::delete('/delete/{id}', 'delete')->name('delete');
                Route::get('/leaderboard/{id}', 'leaderboard')->name('leaderboard');
                Route::post('/calculate-rankings/{id}', 'calculateRankings')->name('calculate');
            });
    });

    // Introductions (Giới thiệu nền tảng)
    Route::controller(App\Admin\Http\Controllers\Introduction\IntroductionController::class)
        ->prefix('/gioi-thieu')
        ->as('introduction.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createIntroduction', 'auth:admin']], function () {
                Route::get('/them', 'create')->name('create');
                Route::post('/them', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewIntroduction', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/sua/{id}', 'edit')->name('edit');
                Route::post('/multiple', 'actionMultipleRecode')->name('multiple');
            });
            Route::group(['middleware' => ['permission:updateIntroduction', 'auth:admin']], function () {
                Route::put('/sua', 'update')->name('update');
            });
            Route::group(['middleware' => ['permission:deleteIntroduction', 'auth:admin']], function () {
                Route::delete('/xoa/{id}', 'delete')->name('delete');
            });
        });

    // Experts (Hồ sơ Chuyên gia / Bác sĩ)
    Route::controller(App\Admin\Http\Controllers\Expert\ExpertController::class)
        ->prefix('/chuyen-gia')
        ->as('expert.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createExpert', 'auth:admin']], function () {
                Route::get('/them', 'create')->name('create');
                Route::post('/them', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewExpert', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/sua/{id}', 'edit')->name('edit');
                Route::post('/multiple', 'actionMultipleRecode')->name('multiple');
            });
            Route::group(['middleware' => ['permission:updateExpert', 'auth:admin']], function () {
                Route::put('/sua', 'update')->name('update');
            });
            Route::group(['middleware' => ['permission:deleteExpert', 'auth:admin']], function () {
                Route::delete('/xoa/{id}', 'delete')->name('delete');
            });
        });

    // Expert Categories (Danh mục Chuyên đề)
    Route::controller(App\Admin\Http\Controllers\ExpertCategory\ExpertCategoryController::class)
        ->prefix('/chuyen-muc-chuyen-gia')
        ->as('expert_category.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createExpertCategory', 'auth:admin']], function () {
                Route::get('/them', 'create')->name('create');
                Route::post('/them', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewExpertCategory', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/sua/{id}', 'edit')->name('edit');
                Route::post('/multiple', 'actionMultipleRecode')->name('multiple');
            });
            Route::group(['middleware' => ['permission:updateExpertCategory', 'auth:admin']], function () {
                Route::put('/sua', 'update')->name('update');
            });
            Route::group(['middleware' => ['permission:deleteExpertCategory', 'auth:admin']], function () {
                Route::delete('/xoa/{id}', 'delete')->name('delete');
            });
        });

    // Expert Posts (Bài viết & Lời khuyên Chuyên gia)
    Route::controller(App\Admin\Http\Controllers\ExpertPost\ExpertPostController::class)
        ->prefix('/bai-viet-chuyen-gia')
        ->as('expert_post.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createExpertPost', 'auth:admin']], function () {
                Route::get('/them', 'create')->name('create');
                Route::post('/them', 'store')->name('store');
            });
            Route::group(['middleware' => ['permission:viewExpertPost', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/sua/{id}', 'edit')->name('edit');
                Route::post('/multiple', 'actionMultipleRecode')->name('multiple');
            });
            Route::group(['middleware' => ['permission:updateExpertPost', 'auth:admin']], function () {
                Route::put('/sua', 'update')->name('update');
            });
            Route::group(['middleware' => ['permission:deleteExpertPost', 'auth:admin']], function () {
                Route::delete('/xoa/{id}', 'delete')->name('delete');
            });
        });

    // Fetal Growth Standards (Chuẩn phát triển thai nhi)
    Route::controller(App\Admin\Http\Controllers\FetalGrowthStandard\FetalGrowthStandardController::class)
        ->prefix('/chuan-phat-trien-thai-nhi')
        ->as('fetal-growth-standard.')
        ->group(function () {
            Route::group(['middleware' => ['permission:createFetalGrowthStandard', 'auth:admin']], function () {
                Route::get('/them', 'create')->name('create');
                Route::post('/them', 'store')->name('store');
                Route::post('/import', 'import')->name('import');
            });
            Route::group(['middleware' => ['permission:viewFetalGrowthStandard', 'auth:admin']], function () {
                Route::get('/', 'index')->name('index');
                Route::get('/download-template', 'downloadTemplate')->name('downloadTemplate');
                Route::get('/sua/{id}', 'edit')->name('edit');
                Route::post('/multiple', 'actionMultipleRecords')->name('multiple');
            });
            Route::group(['middleware' => ['permission:updateFetalGrowthStandard', 'auth:admin']], function () {
                Route::put('/sua', 'update')->name('update');
            });
            Route::group(['middleware' => ['permission:deleteFetalGrowthStandard', 'auth:admin']], function () {
                Route::delete('/xoa/{id}', 'delete')->name('delete');
            });
        });

    // Form Đánh Giá Chăm Con 360 & Nâng cấp gói VIP + Quản lý câu hỏi khảo sát động
    Route::controller(App\Admin\Http\Controllers\AppFeedback\AppFeedbackController::class)
        ->prefix('/danh-gia-ung-dung')
        ->as('app_feedback.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/detail/{id}', 'showDetail')->name('detail');
            Route::post('/reward-package', 'updateRewardPackage')->name('update_reward_package');
            Route::post('/grant-vip/{id}', 'grantVip')->name('grant_vip');
            Route::post('/status/{id}', 'updateStatus')->name('update_status');

            // Quản lý câu hỏi khảo sát động trên CMS
            Route::get('/questions', 'listQuestions')->name('questions.index');
            Route::post('/questions', 'storeQuestion')->name('questions.store');
            Route::put('/questions/{id}', 'updateQuestion')->name('questions.update');
            Route::delete('/questions/{id}', 'destroyQuestion')->name('questions.destroy');
            Route::post('/questions/{id}/toggle', 'toggleQuestion')->name('questions.toggle');
            Route::post('/questions/reorder', 'reorderQuestions')->name('questions.reorder');
        });

    //auth
    Route::controller(App\Admin\Http\Controllers\Auth\ProfileController::class)
        ->prefix('/thong-tin-ca-nhan')
        ->as('profile.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::put('/', 'update')->name('update');
        });

    Route::controller(App\Admin\Http\Controllers\Auth\ChangePasswordController::class)
        ->prefix('/mat-khau')
        ->as('password.')
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::put('/', 'update')->name('update');
        });

    Route::post('/logout', [App\Admin\Http\Controllers\Auth\LogoutController::class, 'logout'])->name('logout');
});
