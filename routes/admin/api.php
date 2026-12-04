<?php

Route::middleware(['auth', 'is.admin'])->group(function () {
    Route::get('/admin/guide-quests', ['uses' => 'Api\GuideQuests\GuideQuestsController@index']);
    Route::get('/admin/guide-quests/{guideQuest}', ['uses' => 'Api\GuideQuests\GuideQuestsController@show']);
    Route::get('/admin/manage-guide-quest', ['uses' => 'Api\GuideQuests\GuideQuestsController@guideQuest']);
    Route::post('/admin/store-guide-quest', ['uses' => 'Api\GuideQuests\GuideQuestsController@storeFormResponse']);
    Route::put('/admin/guide-quests/{guideQuest}/walkthrough', ['uses' => 'Api\GuideQuests\GuideQuestsController@storeWalkthrough']);
    Route::get('/admin/chat-messages', ['uses' => 'Api\AdminMessagesController@index']);

    Route::get('/admin/statistics/dashboard-data', ['uses' => 'StatisticsController@dashboardData']);

    Route::get('/admin/info-section/page', ['uses' => 'Api\InformationController@getPage']);
    Route::post('/admin/info-section/store-page', ['uses' => 'Api\InformationController@storePage']);
    Route::post('/admin/info-section/update-page', ['uses' => 'Api\InformationController@updatePage']);
    Route::post('/admin/info-section/add-section', ['uses' => 'Api\InformationController@addSection']);
    Route::post('/admin/info-section/delete-section/{infoPage}', ['uses' => 'Api\InformationController@deleteSection']);
    Route::post('/admin/info-section/delete-page', ['uses' => 'Api\InformationController@deletePage']);

    Route::get('/admin/event-calendar/fetch-events', ['uses' => 'Api\EventScheduleController@index']);
    Route::post('/admin/create-new-event', ['uses' => 'Api\EventScheduleController@createEvent']);
    Route::post('/admin/update-event/{scheduledEvent}', ['uses' => 'Api\EventScheduleController@updateEvent']);
    Route::post('/admin/delete-event', ['uses' => 'Api\EventScheduleController@deleteEvent']);
    Route::post('/admin/create-multiple-events', ['uses' => 'Api\EventScheduleController@createMultipleEvents']);
});
