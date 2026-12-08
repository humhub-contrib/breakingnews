<?php

namespace breakingnews\functional;

use breakingnews\FunctionalTester;
use Codeception\Scenario;
use humhub\components\Controller;
use humhub\components\gates\GateManager;
use humhub\components\gates\UserGate;
use humhub\modules\breakingnews\Module;
use humhub\modules\content\models\ContentContainerSetting;
use humhub\modules\user\models\User;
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

    public function testNewsIsMarkedAsSeenWhenDelivered(FunctionalTester $I)
    {
        $I->wantToTest('if the news is marked as seen when the modal is delivered, not when a page is rendered');

        $this->saveActiveNews();

        $I->amUser1();
        $I->expect('the news is not marked as seen by rendering the dashboard');
        $I->dontSeeRecord(ContentContainerSetting::class, $this->seenAttributes('User1'));

        $I->amGoingTo('load the news modal');
        $I->amOnRoute('/breakingnews/index');
        $I->seeRecord(ContentContainerSetting::class, $this->seenAttributes('User1'));
    }

    public function testNewsIsNotShownOnLoginLayout(FunctionalTester $I)
    {
        $I->wantToTest('if the news is not shown on pages with the login layout, regardless of the alias used');

        $I->amUser1();
        $this->saveActiveNews();

        // The layout is only checked on web requests, but the tests run in the CLI
        Yii::$app->request->setIsConsoleRequest(false);
        Yii::$app->controller = new Controller('test', Yii::$app);

        Yii::$app->controller->layout = '@humhub/views/layouts/main';
        $I->seeBreakingNews();

        Yii::$app->controller->layout = '@humhub/modules/user/views/layouts/main';
        $I->dontSeeBreakingNews();

        // Used e.g. by the 2FA check page
        Yii::$app->controller->layout = '@user/views/layouts/main';
        $I->dontSeeBreakingNews();
    }

    public function testNewsIsHeldBackWhileGateIsOpen(FunctionalTester $I, Scenario $scenario)
    {
        if (!class_exists(GateManager::class)) {
            $scenario->skip('User gates are available since HumHub 1.19');
        }

        $I->wantToTest('if the news is held back and not marked as seen while a user gate (e.g. 2FA) is open');

        $I->amUser1();
        $this->saveActiveNews();

        $gate = new class extends UserGate {
            public function getId(): string
            {
                return 'breakingnews-test';
            }

            public function getSortOrder(): int
            {
                return self::SORT_ONBOARDING;
            }

            public function isOpen(): bool
            {
                return true;
            }

            public function getRoute(): array
            {
                return ['/user/account/edit'];
            }

            public function isCacheable(): bool
            {
                return false;
            }
        };
        Yii::$app->gateManager->register($gate);

        $I->amGoingTo('open the dashboard while the gate is open');
        $I->amOnRoute('/dashboard/dashboard');
        $I->expect('the gate page is rendered and the news is neither shown nor marked as seen');
        $I->seeInCurrentUrl('account');
        $I->dontSeeBreakingNews();
        $I->dontSeeRecord(ContentContainerSetting::class, $this->seenAttributes('User1'));

        $I->expect('the news modal cannot be loaded while the gate is open');
        $I->sendAjaxGetRequest('/index-test.php?r=breakingnews%2Findex');
        $I->seeResponseCodeIs(401);
        $I->dontSeeRecord(ContentContainerSetting::class, $this->seenAttributes('User1'));

        $I->amGoingTo('close the gate');
        Yii::$app->gateManager->deregister($gate->getId());
        $I->amOnDashboard();
        $I->expectTo('see the breaking news');
        $I->seeBreakingNews();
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

    private function saveActiveNews(): void
    {
        $form = new EditForm();
        $form->title = 'MyTitle';
        $form->active = true;
        $form->reset = true;
        $form->message = 'Test Message';
        $form->save();
    }

    private function seenAttributes(string $username): array
    {
        return [
            'module_id' => 'breakingnews',
            'contentcontainer_id' => User::findOne(['username' => $username])->contentcontainer_id,
            'name' => 'timestamp',
            'value' => (string)$this->module->settings->get('timestamp'),
        ];
    }
}
