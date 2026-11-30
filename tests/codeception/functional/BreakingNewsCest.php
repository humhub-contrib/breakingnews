<?php

namespace breakingnews\functional;

use breakingnews\FunctionalTester;
use humhub\modules\breakingnews\Module;
use Yii;
use humhub\modules\breakingnews\models\EditForm;

class BreakingNewsCest
{
    /**
     * @var Module
     */
    public $module;

    public function _before()
    {
        $this->module = Yii::$app->getModule('breakingnews');
        Yii::$app->cache->flush();
        $this->module->settings->delete('title');
        $this->module->settings->delete('message');
        $this->module->settings->delete('active');
        $this->module->settings->delete('timestamp');
    }

    public function testNewsActivation(FunctionalTester $I)
    {
        $I->amUser();
        $I->wantToTest('if the news activation works as expected');
        $I->amGoingTo('save the news form without activation');

        $form = new EditForm();
        $form->title = 'MyTitle';
        $form->active = false;
        $form->reset = true;
        $form->message = 'Test Message';
        $form->save();

        $I->expect('not to see the breaking news');
        $I->dontSeeBreakingNews();

        $I->amGoingTo('activate the news form');
        $form->active = true;
        $form->save();
        $I->expectTo('see the breaking news');
        $I->seeBreakingNews();

        $I->amGoingTo('see not expired breaking news');
        $form->active = true;
        $form->expiresAt = (new \DateTime())->modify('+10 days')->format('Y-m-d H:i:s');
        $form->save();
        $I->expectTo('see the breaking news');
        $I->seeBreakingNews();

        $I->amGoingTo('not to see expired breaking news');
        // The form rejects a past expiration date for an active news, so the news expires on its own
        $this->module->settings->set('expiresAt', (new \DateTime())->modify('-10 days')->format('Y-m-d H:i:s'));
        $I->expectTo('not to see the breaking news');
        $I->dontSeeBreakingNews();

        $I->amGoingTo('save the breaking news form again without activation');
        $form->active = false;
        $form->save();
        $I->expect('not to see the breaking news');
        $I->dontSeeBreakingNews();
    }

    public function testPlaceholders(FunctionalTester $I)
    {
        $I->wantToTest('if the placeholders are replaced with the values of the viewing user');

        $form = new EditForm();
        $form->title = 'Hello {firstname}!';
        $form->active = true;
        $form->reset = true;
        $form->message = 'Welcome **{firstname} {lastname}**, {unknown}';
        $form->save();

        $I->amUser1();
        $I->amOnRoute('/breakingnews/index');
        $I->see('Hello Peter!');
        $I->see('Welcome Peter Tester, {unknown}');
        $I->dontSee('{firstname}');
    }

    public function testPlaceholdersHint(FunctionalTester $I)
    {
        $I->wantToTest('if the available placeholders are listed in the configuration');

        $I->amAdmin();
        $I->amOnRoute('/breakingnews/admin');
        $I->see('{displayName}');
        $I->see('{firstname}');
        $I->see('{lastname}');
    }

}
