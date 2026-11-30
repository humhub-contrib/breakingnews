<?php

namespace humhub\modules\breakingnews\helpers;

use humhub\helpers\Html;
use humhub\modules\user\models\ProfileField;
use humhub\modules\user\models\User;
use Throwable;

/**
 * Placeholders like `{firstname}` in the title and message, which are filled in with the values of the user who
 * views the breaking news.
 *
 * Besides `{displayName}` and `{username}`, every visible profile field can be used by its internal name.
 */
class Placeholders
{
    private const PATTERN = '/\{([a-zA-Z0-9_]+)\}/';

    /**
     * @return string[] the placeholders which can be used in the title and message
     */
    public static function getAvailable(): array
    {
        $names = ['displayName', 'username'];
        foreach (self::findProfileFields() as $profileField) {
            $names[] = $profileField->internal_name;
        }

        return array_map(static fn($name) => '{' . $name . '}', array_values(array_unique($names)));
    }

    /**
     * Fills in the placeholders of the given HTML (the encoded title or the converted message).
     *
     * The placeholders are replaced in the final HTML, so the values are neither interpreted as Markdown
     * nor broken by escaped characters of the stored Markdown (e.g. `{phone\_work}`).
     *
     * @param string $html HTML which may contain placeholders
     * @param User|null $user the user whose values are filled in
     * @return string HTML with HTML encoded values
     */
    public static function replace(string $html, ?User $user): string
    {
        if ($user === null || !preg_match_all(self::PATTERN, $html, $matches)) {
            return $html;
        }

        $values = self::getValues($user, array_unique($matches[1]));

        return strtr($html, array_map(static fn($value) => Html::encode($value), $values));
    }

    /**
     * @param User $user
     * @param string[] $names the names of the used placeholders
     * @return array<string, string> placeholder => plain text value, unknown placeholders are not included
     */
    private static function getValues(User $user, array $names): array
    {
        $values = [];
        foreach (self::findProfileFields($names) as $profileField) {
            // The value as displayed on the profile, e.g. the label of a select option or a formatted date
            $value = (string)$profileField->getUserValue($user, false);
            // Some field types return HTML (e.g. a link for a URL or line breaks for a text area)
            $values['{' . $profileField->internal_name . '}'] = trim(html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        $values['{displayName}'] = (string)$user->displayName;
        $values['{username}'] = (string)$user->username;

        return $values;
    }

    /**
     * Only the profile fields which are visible on the profile (like on the "About" page of the own profile)
     *
     * @param string[]|null $names to restrict the profile fields to the given internal names
     * @return ProfileField[]
     */
    private static function findProfileFields(?array $names = null): array
    {
        $query = ProfileField::find()
            ->where(['visible' => 1])
            ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC]);

        if ($names !== null) {
            $query->andWhere(['internal_name' => $names]);
        }

        $profileFields = [];
        foreach ($query->all() as $profileField) {
            /** @var ProfileField $profileField */
            try {
                $fieldType = $profileField->getFieldType();
            } catch (Throwable) {
                $fieldType = null;
            }

            // Skip fields with an invalid field type (e.g. of a disabled module)
            if ($fieldType !== null) {
                $profileFields[] = $profileField;
            }
        }

        return $profileFields;
    }
}
