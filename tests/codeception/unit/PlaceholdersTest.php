<?php

namespace tests\codeception\unit\modules\breakingnews;

use humhub\helpers\Html;
use humhub\modules\breakingnews\helpers\Placeholders;
use humhub\modules\content\widgets\richtext\converter\RichTextToHtmlConverter;
use humhub\modules\user\models\ProfileField;
use humhub\modules\user\models\User;
use tests\codeception\_support\HumHubDbTestCase;

class PlaceholdersTest extends HumHubDbTestCase
{
    public function testAvailablePlaceholders()
    {
        $placeholders = Placeholders::getAvailable();

        $this->assertContains('{displayName}', $placeholders);
        $this->assertContains('{username}', $placeholders);
        $this->assertContains('{firstname}', $placeholders);
        $this->assertContains('{lastname}', $placeholders);
    }

    public function testHiddenProfileFieldIsNotAvailable()
    {
        ProfileField::updateAll(['visible' => 0], ['internal_name' => 'lastname']);

        $this->assertNotContains('{lastname}', Placeholders::getAvailable());
        $this->assertEquals(
            'Hello Peter {lastname}',
            Placeholders::replace('Hello {firstname} {lastname}', User::findOne(['id' => 2])),
        );
    }

    public function testReplaceInTitle()
    {
        $user = User::findOne(['id' => 2]);

        $this->assertEquals(
            'Hello Peter Tester (' . Html::encode($user->username) . ')!',
            Placeholders::replace(Html::encode('Hello {firstname} {lastname} ({username})!'), $user),
        );
    }

    public function testReplaceInMessage()
    {
        $user = User::findOne(['id' => 2]);
        $html = Placeholders::replace(RichTextToHtmlConverter::process("**Hello {firstname}**,\n\nwelcome {displayName}!"), $user);

        $this->assertStringContainsString('<strong>Hello Peter</strong>', $html);
        $this->assertStringContainsString('welcome ' . Html::encode($user->displayName) . '!', $html);
        $this->assertStringNotContainsString('{', $html);

        // The editor may escape underscores in the stored Markdown, so the placeholders are replaced in the converted HTML
        $this->assertStringContainsString('{phone_work}', RichTextToHtmlConverter::process('{phone\_work}'));
    }

    public function testValuesAreEncoded()
    {
        $user = User::findOne(['id' => 2]);
        $user->profile->updateAttributes(['firstname' => '<b>Pe&ter</b> *bold*']);

        $this->assertEquals(
            'Hello &lt;b&gt;Pe&amp;ter&lt;/b&gt; *bold*',
            Placeholders::replace(Html::encode('Hello {firstname}'), $user),
        );

        $html = Placeholders::replace(RichTextToHtmlConverter::process('Hello {firstname}'), $user);
        $this->assertStringContainsString('Hello &lt;b&gt;Pe&amp;ter&lt;/b&gt; *bold*', $html);
        $this->assertStringNotContainsString('<b>', $html);
        $this->assertStringNotContainsString('<em>', $html);
    }

    public function testUnknownAndEmptyPlaceholders()
    {
        $user = User::findOne(['id' => 2]);
        $user->profile->updateAttributes(['mobile' => null]);

        $this->assertEquals(
            'Mobile: , {unknown} {firstname-}',
            Placeholders::replace('Mobile: {mobile}, {unknown} {firstname-}', $user),
        );
    }

    public function testValueIsNotReplacedTwice()
    {
        $user = User::findOne(['id' => 2]);
        $user->profile->updateAttributes(['firstname' => '{lastname}']);

        $this->assertEquals('{lastname} Tester', Placeholders::replace('{firstname} {lastname}', $user));
    }

    public function testUrlFieldIsPlainText()
    {
        $profileField = ProfileField::findOne(['internal_name' => 'url']);
        $config = json_decode($profileField->field_type_config, true);
        $config['validator'] = 'url';
        $profileField->updateAttributes(['field_type_config' => json_encode($config)]);

        $user = User::findOne(['id' => 2]);
        $user->profile->updateAttributes(['url' => 'https://www.humhub.com/?a=1&b=2']);

        $this->assertEquals(
            'Website: https://www.humhub.com/?a=1&amp;b=2',
            Placeholders::replace('Website: {url}', $user),
        );
    }

    public function testNoUser()
    {
        $this->assertEquals('Hello {firstname}', Placeholders::replace('Hello {firstname}', null));
    }
}
