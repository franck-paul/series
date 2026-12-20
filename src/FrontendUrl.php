<?php

/**
 * @brief series, a plugin for Dotclear 2
 *
 * @package Dotclear
 * @subpackage Plugins
 *
 * @author Franck Paul and contributors
 *
 * @copyright Franck Paul contact@open-time.net
 * @copyright GPL-2.0 https://www.gnu.org/licenses/gpl-2.0.html
 */

declare(strict_types=1);

namespace Dotclear\Plugin\series;

use Dotclear\App;
use Dotclear\Core\Url;

class FrontendUrl extends Url
{
    /**
     * @param      null|string  $args   The arguments
     */
    public static function serie(?string $args): void
    {
        $page_number = self::getPageNumber($args);

        $args = is_string($args) ? $args : '';
        if ($args === '' && $page_number === false) {
            self::p404();
        } elseif ((bool) preg_match('%(.*?)/feed/(rss2|atom)?$%u', $args, $m)) {
            $type = ($m[2] ?? '') === 'atom' ? 'atom' : 'rss2';
            $mime = 'application/xml';

            App::frontend()->context()->meta = App::meta()->computeMetaStats(
                App::meta()->getMetadata([
                    'meta_type' => 'serie',
                    'meta_id'   => $m[1],
                ])
            );

            if (App::frontend()->context()->meta->isEmpty()) {
                self::p404();
            } else {
                $tpl = $type;

                if ($type === 'atom') {
                    $mime = 'application/atom+xml';
                }

                self::serveDocument($tpl . '.xml', $mime);
            }
        } else {
            if ($page_number !== false) {
                App::frontend()->setPageNumber($page_number);
            }

            App::frontend()->context()->meta = App::meta()->computeMetaStats(
                App::meta()->getMetadata([
                    'meta_type' => 'serie',
                    'meta_id'   => $args,
                ])
            );

            if (App::frontend()->context()->meta->isEmpty()) {
                self::p404();
            } else {
                self::serveDocument('serie.html');
            }
        }
    }

    public static function series(): void
    {
        self::serveDocument('series.html');
    }

    /**
     * @param      null|string  $args   The arguments
     */
    public static function serieFeed(?string $args): void
    {
        if (!(bool) preg_match('#^(.+)/(atom|rss2)(/comments)?$#', (string) $args, $m)) {
            self::p404();
        } else {
            $serie    = $m[1];
            $type     = $m[2];
            $comments = isset($m[3]);

            App::frontend()->context()->meta = App::meta()->computeMetaStats(
                App::meta()->getMetadata([
                    'meta_type' => 'serie',
                    'meta_id'   => $serie,
                ])
            );

            if (App::frontend()->context()->meta->isEmpty()) {
                // The specified serie does not exist.
                self::p404();
            } else {
                $meta_id = App::frontend()->context()->meta->strField('meta_id');
                if ($meta_id === '') {
                    // Serie id not given
                    self::p404();
                }

                App::frontend()->context()->feed_subtitle = ' - ' . __('Serie') . ' - ' . $meta_id;

                $mime = $type === 'atom' ? 'application/atom+xml' : 'application/xml';

                $tpl = $type;
                if ($comments) {
                    $tpl .= '-comments';
                    App::frontend()->context()->nb_comment_per_page = App::blog()->settings()->get('system')->getInt('nb_comment_per_feed');
                } else {
                    App::frontend()->context()->nb_entry_per_page = App::blog()->settings()->get('system')->getInt('nb_post_per_feed');
                    App::frontend()->context()->short_feed_items  = App::blog()->settings()->get('system')->getBool('short_feed_items');
                }

                $tpl .= '.xml';

                self::serveDocument($tpl, $mime);
            }
        }
    }
}
