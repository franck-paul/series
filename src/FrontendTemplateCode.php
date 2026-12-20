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

class FrontendTemplateCode
{
    /**
     * PHP code for tpl:Series block
     */
    public static function Series(
        string $_type_,
        mixed $_limit_,
        string $_sortby_,
        string $_order_,
        string $_content_HTML,
    ): void {
        $series_options = [
            'meta_type' => $_type_,
            'limit'     => $_limit_,
        ];
        if ($_sortby_ !== 'meta_id_lower') {
            $series_options['order'] = $_sortby_ . ' ' . ($_order_ === 'asc' ? 'ASC' : 'DESC');
        }
        App::frontend()->context()->meta = App::meta()->computeMetaStats(App::meta()->getMetadata($series_options));
        if ($_sortby_ === 'meta_id_lower') {
            App::frontend()->context()->meta->lexicalSort($_sortby_, $_order_);
        } else {
            App::frontend()->context()->meta->sort($_sortby_, $_order_);
        }
        while (App::frontend()->context()->meta->fetch()) : ?>
            $_content_HTML
        <?php endwhile;
        App::frontend()->context()->meta = null;
        unset($series_options);
    }

    /**
     * PHP code for tpl:SeriesHeader block
     */
    public static function SeriesHeader(
        string $_content_HTML
    ): void {
        if (App::frontend()->context()->meta instanceof \Dotclear\Database\MetaRecord && App::frontend()->context()->meta->isStart()) : ?>
            $_content_HTML
        <?php endif;
    }

    /**
     * PHP code for tpl:SeriesFooter block
     */
    public static function SeriesFooter(
        string $_content_HTML
    ): void {
        if (App::frontend()->context()->meta instanceof \Dotclear\Database\MetaRecord && App::frontend()->context()->meta->isEnd()) : ?>
            $_content_HTML
            <?php endif;
    }

    /**
     * PHP code for tpl:Series block
     */
    public static function EntrySeries(
        string $_type_,
        string $_sortby_,
        string $_order_,
        string $_content_HTML,
    ): void {
        if (App::frontend()->context()->posts instanceof \Dotclear\Database\MetaRecord) {
            $series_post_meta = App::frontend()->context()->posts->strField('post_meta');
            if ($series_post_meta !== '') {
                App::frontend()->context()->meta = App::meta()->getMetaRecordset($series_post_meta, $_type_);
                if ($_sortby_ === 'meta_id_lower') {
                    App::frontend()->context()->meta->lexicalSort($_sortby_, $_order_);
                } else {
                    App::frontend()->context()->meta->sort($_sortby_, $_order_);
                }
                while (App::frontend()->context()->meta->fetch()) : ?>
                    $_content_HTML
                    <?php endwhile;
                App::frontend()->context()->meta = null;
            }
            unset($series_post_meta);
        }
    }

    /**
     * PHP code for tpl:SerieID value
     *
     * @param      array<int|string, mixed>     $_params_  The parameters
     */
    public static function SerieID(
        array $_params_,
        string $_tag_
    ): void {
        $series_meta_id = App::frontend()->context()->meta instanceof \Dotclear\Database\MetaRecord ? App::frontend()->context()->meta->strField('meta_id') : '';
        echo App::frontend()->context()::global_filters(
            $series_meta_id,
            $_params_,
            $_tag_
        );
        unset($series_meta_id);
    }

    /**
     * PHP code for tpl:SerieCount value
     *
     * @param      array<int|string, mixed>     $_params_  The parameters
     */
    public static function SerieCount(
        array $_params_,
        string $_tag_
    ): void {
        $series_count = App::frontend()->context()->meta instanceof \Dotclear\Database\MetaRecord ? App::frontend()->context()->meta->intField('count') : 0;
        echo App::frontend()->context()::global_filters(
            (string) $series_count,
            $_params_,
            $_tag_
        );
        unset($series_count);
    }

    /**
     * PHP code for tpl:SeriePercent value
     *
     * @param      array<int|string, mixed>     $_params_  The parameters
     */
    public static function SeriePercent(
        array $_params_,
        string $_tag_
    ): void {
        $series_percent = App::frontend()->context()->meta instanceof \Dotclear\Database\MetaRecord ? App::frontend()->context()->meta->intField('percent') : 0;
        echo App::frontend()->context()::global_filters(
            (string) $series_percent,
            $_params_,
            $_tag_
        );
        unset($series_percent);
    }

    /**
     * PHP code for tpl:SerieRoundPercent value
     *
     * @param      array<int|string, mixed>     $_params_  The parameters
     */
    public static function SerieRoundPercent(
        array $_params_,
        string $_tag_
    ): void {
        $series_roundpercent = App::frontend()->context()->meta instanceof \Dotclear\Database\MetaRecord ? App::frontend()->context()->meta->intField('roundpercent') : 0;
        echo App::frontend()->context()::global_filters(
            (string) $series_roundpercent,
            $_params_,
            $_tag_
        );
        unset($series_roundpercent);
    }

    /**
     * PHP code for tpl:SerieURL value
     *
     * @param      array<int|string, mixed>     $_params_  The parameters
     */
    public static function SerieURL(
        array $_params_,
        string $_tag_
    ): void {
        $series_meta_id = App::frontend()->context()->meta instanceof \Dotclear\Database\MetaRecord ? App::frontend()->context()->meta->strField('meta_id') : '';
        echo App::frontend()->context()::global_filters(
            App::blog()->url() . App::url()->getURLFor('serie', rawurlencode($series_meta_id)),
            $_params_,
            $_tag_
        );
        unset($series_meta_id);
    }

    /**
     * PHP code for tpl:SerieCloudURL value
     *
     * @param      array<int|string, mixed>     $_params_  The parameters
     */
    public static function SerieCloudURL(
        array $_params_,
        string $_tag_
    ): void {
        echo App::frontend()->context()::global_filters(
            App::blog()->url() . App::url()->getURLFor('series'),
            $_params_,
            $_tag_
        );
    }

    /**
     * PHP code for tpl:SerieFeedURL value
     *
     * @param      array<int|string, mixed>     $_params_  The parameters
     */
    public static function SerieFeedURL(
        string $_type_,
        array $_params_,
        string $_tag_
    ): void {
        $series_meta_id = App::frontend()->context()->meta instanceof \Dotclear\Database\MetaRecord ? App::frontend()->context()->meta->strField('meta_id') : '';
        echo App::frontend()->context()::global_filters(
            App::blog()->url() . App::url()->getURLFor('serie_feed', rawurlencode($series_meta_id) . '/' . $_type_),
            $_params_,
            $_tag_
        );
        unset($series_meta_id);
    }

    /**
     * PHP code for tpl:SerieEntryNext block
     */
    public static function SerieEntryNext(
        string $_content_HTML,
    ): void {
        if (
            App::frontend()->context()->posts instanceof \Dotclear\Database\MetaRecord
            && App::frontend()->context()->meta instanceof \Dotclear\Database\MetaRecord
        ) {
            $series_meta_id   = App::frontend()->context()->meta->strField('meta_id');
            $series_post_id   = App::frontend()->context()->posts->intField('post_id');
            $series_post_dt   = App::frontend()->context()->posts->strField('post_dt');
            $series_post_type = App::frontend()->context()->posts->strField('post_type');
            if ($series_meta_id !== '') {
                $series_next_params = [
                    'post_type' => $series_post_type,
                    'meta_type' => 'serie',
                    'meta_id'   => $series_meta_id,
                    'sql'       => "AND (P.post_dt > '" . App::db()->con()->escapeStr($series_post_dt) . "' "
                        . "OR (P.post_dt = '" . App::db()->con()->escapeStr($series_post_dt) . "' "
                        . 'AND P.post_id > ' . $series_post_id . '))',
                    'order' => 'P.post_dt ASC, P.post_id ASC',
                    'limit' => 1,
                ];
                $series_next_rs = App::meta()->getPostsByMeta($series_next_params);
                if (!$series_next_rs->isEmpty()) {
                    $series_saved_posts               = App::frontend()->context()->posts;
                    App::frontend()->context()->posts = $series_next_rs;
                    while (App::frontend()->context()->posts->fetch()) : ?>
                        $_content_HTML
                    <?php endwhile;
                    App::frontend()->context()->posts = $series_saved_posts;
                }
                unset($series_next_rs, $series_next_params, $series_saved_posts);
            }
            unset($series_meta_id, $series_post_id, $series_post_dt, $series_post_type);
        }
    }

    /**
     * PHP code for tpl:SerieEntryPrevious block
     */
    public static function SerieEntryPrevious(
        string $_content_HTML,
    ): void {
        if (
            App::frontend()->context()->posts instanceof \Dotclear\Database\MetaRecord
            && App::frontend()->context()->meta instanceof \Dotclear\Database\MetaRecord
        ) {
            $series_meta_id   = App::frontend()->context()->meta->strField('meta_id');
            $series_post_id   = App::frontend()->context()->posts->intField('post_id');
            $series_post_dt   = App::frontend()->context()->posts->strField('post_dt');
            $series_post_type = App::frontend()->context()->posts->strField('post_type');
            if ($series_meta_id !== '') {
                $series_prev_params = [
                    'post_type' => $series_post_type,
                    'meta_type' => 'serie',
                    'meta_id'   => $series_meta_id,
                    'sql'       => "AND (P.post_dt < '" . App::db()->con()->escapeStr($series_post_dt) . "' "
                        . "OR (P.post_dt = '" . App::db()->con()->escapeStr($series_post_dt) . "' "
                        . 'AND P.post_id < ' . $series_post_id . '))',
                    'order' => 'P.post_dt DESC, P.post_id DESC',
                    'limit' => 1,
                ];
                $series_prev_rs = App::meta()->getPostsByMeta($series_prev_params);
                if (!$series_prev_rs->isEmpty()) {
                    $series_saved_posts               = App::frontend()->context()->posts;
                    App::frontend()->context()->posts = $series_prev_rs;
                    while (App::frontend()->context()->posts->fetch()) : ?>
                        $_content_HTML
                    <?php endwhile;
                    App::frontend()->context()->posts = $series_saved_posts;
                }
                unset($series_prev_rs, $series_prev_params, $series_saved_posts);
            }
            unset($series_meta_id, $series_post_id, $series_post_dt, $series_post_type);
        }
    }
}
