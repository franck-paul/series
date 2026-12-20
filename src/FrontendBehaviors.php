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

use ArrayObject;
use Dotclear\App;
use Dotclear\Database\MetaRecord;
use Dotclear\Helper\Html\Html;
use Dotclear\Plugin\TemplateHelper\Code;

class FrontendBehaviors
{
    public static function publicEntryAfterContent(): string
    {
        $settings = My::settings();
        if (!$settings->getBool('series_nav', false)) {
            return '';
        }

        if (!App::url()->isType(['post', 'page'])) {
            return '';
        }

        $posts = App::frontend()->context()->posts;
        if (!$posts instanceof MetaRecord) {
            return '';
        }

        $post_meta = $posts->strField('post_meta');
        if ($post_meta === '') {
            return '';
        }

        $metas = App::meta()->getMetaRecordset($post_meta, 'serie');
        $metas->lexicalSort('meta_id_lower', 'asc');

        $post_id   = $posts->intField('post_id');
        $post_dt   = $posts->strField('post_dt');
        $post_type = $posts->strField('post_type');

        $res = '';

        while ($metas->fetch()) {
            $meta_id = $metas->strField('meta_id');
            if ($meta_id === '') {
                continue;
            }

            $base_params = [
                'post_type' => $post_type,
                'meta_type' => 'serie',
                'meta_id'   => $meta_id,
            ];

            $prev_params        = $base_params;
            $prev_params['sql'] = "AND (P.post_dt < '" . App::db()->con()->escapeStr($post_dt) . "' "
                . "OR (P.post_dt = '" . App::db()->con()->escapeStr($post_dt) . "' "
                . 'AND P.post_id < ' . $post_id . '))';
            $prev_params['order'] = 'P.post_dt DESC, P.post_id DESC';
            $prev_params['limit'] = 1;
            $prev_rs              = App::meta()->getPostsByMeta($prev_params);

            $next_params        = $base_params;
            $next_params['sql'] = "AND (P.post_dt > '" . App::db()->con()->escapeStr($post_dt) . "' "
                . "OR (P.post_dt = '" . App::db()->con()->escapeStr($post_dt) . "' "
                . 'AND P.post_id > ' . $post_id . '))';
            $next_params['order'] = 'P.post_dt ASC, P.post_id ASC';
            $next_params['limit'] = 1;
            $next_rs              = App::meta()->getPostsByMeta($next_params);

            if ($prev_rs->isEmpty() && $next_rs->isEmpty()) {
                continue;
            }

            $serie_url = App::blog()->url() . App::url()->getURLFor('serie', rawurlencode($meta_id));

            $res .= '<div class="series-nav">';
            $res .= '<p class="series-nav-title">' . sprintf(__('Serie: %s'), '<a href="' . $serie_url . '">' . Html::escapeHTML($meta_id) . '</a>') . '</p>';
            $res .= '<ul class="series-nav-links">';

            if (!$prev_rs->isEmpty()) {
                $prev_rs->fetch();
                $res .= '<li class="series-nav-prev"><span class="series-nav-label">' . __('Previous:') . '</span> '
                    . '<a href="' . $prev_rs->getURL() . '">' . Html::escapeHTML($prev_rs->strField('post_title')) . '</a></li>';
            }

            if (!$next_rs->isEmpty()) {
                $next_rs->fetch();
                $res .= '<li class="series-nav-next"><span class="series-nav-label">' . __('Next:') . '</span> '
                    . '<a href="' . $next_rs->getURL() . '">' . Html::escapeHTML($next_rs->strField('post_title')) . '</a></li>';
            }

            $res .= '</ul>';
            $res .= '</div>';
        }

        if ($res !== '') {
            echo '<nav class="series-nav-block" aria-label="' . Html::escapeHTML(__('Series navigation')) . '">' . $res . '</nav>';
        }

        return '';
    }

    public static function publicBreadcrumb(string $context, string $separator): string
    {
        if ($context === 'series') {
            // All series
            return __('All series');
        }

        if ($context === 'serie' && App::frontend()->context()->meta instanceof MetaRecord) {
            // Serie
            $meta_id = App::frontend()->context()->meta->strField('meta_id');
            if ($meta_id !== '') {
                // Get current page if set
                $page = App::frontend()->getPageNumber();
                $ret  = '<a href="' . App::blog()->url() . App::url()->getURLFor('series') . '">' . __('All series') . '</a>';
                if ($page === 0) {
                    $ret .= $separator . $meta_id;
                } else {
                    $ret .= $separator . '<a href="' . App::blog()->url() . App::url()->getURLFor('serie') . '/' . rawurlencode($meta_id) . '">' . $meta_id . '</a>';
                    $ret .= $separator . sprintf(__('page %d'), $page);
                }

                return $ret;
            }
        }

        return '';
    }

    /**
     * @param      string                                               $b      The block
     * @param      array<string, string>|ArrayObject<string, string>    $attr   The attribute
     *
     * @todo use getPHPCode()
     */
    public static function templateBeforeBlock(string $b, array|ArrayObject $attr): string
    {
        if (($b === 'Entries' || $b === 'Comments') && isset($attr['serie'])) {
            return
                '<?php if (!isset($params)) { $params = []; }' .
                "if (!isset(\$params['from'])) { \$params['from'] = ''; }\n" .
                "if (!isset(\$params['sql'])) { \$params['sql'] = ''; }\n" .
                "\$params['from'] .= ', '.App::db()->con()->prefix().'meta METAS ';\n" .
                "\$params['sql'] .= 'AND METAS.post_id = P.post_id ';\n" .
                "\$params['sql'] .= \"AND METAS.meta_type = 'serie' \";\n" .
                "\$params['sql'] .= \"AND METAS.meta_id = '" . App::db()->con()->escapeStr($attr['serie']) . "' \";\n" .
                "?>\n";
        }

        if (empty($attr['no_context']) && ($b === 'Entries' || $b === 'Comments')) {
            return
                '<?php if (App::frontend()->context()->exists("meta") && App::frontend()->context()->meta->rows() && (App::frontend()->context()->meta->meta_type == "serie")) { ' .
                "if (!isset(\$params)) { \$params = []; }\n" .
                "if (!isset(\$params['from'])) { \$params['from'] = ''; }\n" .
                "if (!isset(\$params['sql'])) { \$params['sql'] = ''; }\n" .
                "\$params['from'] .= ', '.App::db()->con()->prefix().'meta METAS ';\n" .
                "\$params['sql'] .= 'AND METAS.post_id = P.post_id ';\n" .
                "\$params['sql'] .= \"AND METAS.meta_type = 'serie' \";\n" .
                "\$params['sql'] .= \"AND METAS.meta_id = '\".App::db()->con()->escapeStr(App::frontend()->context()->meta->meta_id).\"' \";\n" .
                "} ?>\n";
        }

        return '';
    }

    public static function addTplPath(): string
    {
        App::frontend()->template()->appendPath(My::tplPath());

        return '';
    }

    /**
     * Extends tpl:EntryIf attributes.
     *
     * attributes:
     *
     *      has_series  (0|1)   Entry is in one or several series (if 1), or not (if 0)
     *
     * @param   string                      $tag        The current tag
     * @param   ArrayObject<string, mixed>  $attr       The attributes
     * @param   string                      $content    The content
     * @param   ArrayObject<int, string>    $if         The conditions stack
     */
    public static function tplIfConditions(string $tag, ArrayObject $attr, string $content, ArrayObject $if): string
    {
        if ($tag === 'EntryIf' && isset($attr['has_series'])) {
            $sign = (bool) $attr['has_series'] ? '' : '!';
            $if->append($sign . rtrim(Code::getPHPCode(
                self::tplIfConditionsCode(...),
                [],
                false
            ), ';'));
        }

        return '';
    }

    // Template code for tplIfConditions

    protected static function tplIfConditionsCode(): void
    {
        (App::frontend()->context()->posts instanceof \Dotclear\Database\MetaRecord
            && App::frontend()->context()->posts->strField('post_meta') !== ''
            && App::meta()->getMetaRecordset(App::frontend()->context()->posts->strField('post_meta'), 'serie')->count() > 0);
    }
}
