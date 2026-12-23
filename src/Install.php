<?php

declare(strict_types=1);

namespace Dotclear\Plugin\noodles;

use Dotclear\App;
use Dotclear\Database\Statement\UpdateStatement;
use Dotclear\Helper\Process\TraitProcess;
use Exception;

/**
 * @brief   noodles install class.
 * @ingroup noodles
 *
 * @author      Jean-Christian Denis
 * @copyright   GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */
class Install
{
    use TraitProcess;

    public static function init(): bool
    {
        return self::status(My::checkContext(My::INSTALL));
    }

    public static function process(): bool
    {
        if (!self::status()) {
            return false;
        }

        try {
            $s = My::settings();
            $s->put('active', false, 'boolean', 'enable module', false, true);
            $s->put('api', 'https://www.gravatar.com/', 'string', 'external API', false, true);
            $s->put('local', false, 'boolean', 'use local image', false, true);
            $s->put('settings', '[]', 'string', 'noodles settings', false, true);

            // upgrade version < 1.7 : images API in https
            $current = App::version()->getVersion(My::id());
            if ($current !== '' && version_compare($current, '1.7', '<')) {
                foreach ([
                    'http://www.gravatar.com/'   => 'https://www.gravatar.com/',
                    'http://cdn.libravatar.org/' => 'https://seccdn.libravatar.org/',
                ] as $old => $new) {
                    $sql = new UpdateStatement();
                    $sql->ref(App::db()->con()->prefix() . App::blogWorkspace()::NS_TABLE_NAME)
                        ->set('setting_value = ' . $sql->quote($new))
                        ->where('setting_ns = ' . $sql->quote(My::id()))
                        ->and('setting_id = ' . $sql->quote('api'))
                        ->and('setting_value = ' . $sql->quote($old))
                        ->update();
                }
            }

            return true;
        } catch (Exception $e) {
            App::error()->add($e->getMessage());

            return false;
        }
    }
}
