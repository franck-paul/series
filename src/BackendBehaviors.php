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
use Dotclear\Core\Backend\Action\ActionsPosts;
use Dotclear\Core\Backend\Favorites;
use Dotclear\Database\Cursor;
use Dotclear\Database\MetaRecord;
use Dotclear\Helper\Html\Form\Checkbox;
use Dotclear\Helper\Html\Form\Div;
use Dotclear\Helper\Html\Form\Fieldset;
use Dotclear\Helper\Html\Form\Form;
use Dotclear\Helper\Html\Form\Hidden;
use Dotclear\Helper\Html\Form\Label;
use Dotclear\Helper\Html\Form\Legend;
use Dotclear\Helper\Html\Form\Para;
use Dotclear\Helper\Html\Form\Select;
use Dotclear\Helper\Html\Form\Submit;
use Dotclear\Helper\Html\Form\Text;
use Dotclear\Helper\Html\Form\Textarea;
use Dotclear\Helper\Html\Html;
use Dotclear\Interface\Core\UserWorkspaceInterface;
use Dotclear\Plugin\simpleMenu\MenuItemEdit;
use Exception;

class BackendBehaviors
{
    public static function adminDashboardFavorites(Favorites $favorites): string
    {
        $favorites->register('series', [
            'title'          => __('Series'),
            'url'            => My::manageUrl(),
            'menu-icon'      => My::icon(),
            'dashboard-icon' => My::icon(),
            'permissions'    => My::checkContext(My::MENU),
        ]);

        return '';
    }

    /**
     * @return     array<string, string>
     */
    public static function adminSimpleMenuGetCombo(): array
    {
        /**
         * @var        array<string, string>
         */
        $series_combo = [];

        try {
            $rs                             = App::meta()->getMetadata(['meta_type' => 'serie']);
            $series_combo[__('All series')] = '-';
            while ($rs->fetch()) {
                $meta_id = $rs->strField('meta_id');
                if ($meta_id !== '') {
                    $series_combo[$meta_id] = $meta_id;
                }
            }
        } catch (Exception) {
        }

        return $series_combo;
    }

    /**
     * @param      ArrayObject<array-key, array{string, bool}>  $arrayObject  The items
     */
    public static function adminSimpleMenuAddType(ArrayObject $arrayObject): string
    {
        $series_combo = self::adminSimpleMenuGetCombo();
        if (count($series_combo) > 1) {
            $arrayObject['series'] = [__('Series'), true];
        }

        return '';
    }

    public static function adminSimpleMenuSelect(string $item_type, string $id): string
    {
        if ($item_type === 'series') {
            $series_combo = self::adminSimpleMenuGetCombo();

            return (new Para())
                ->items([
                    (new Select($id))
                        ->label(new Label(__('Select serie (if necessary):')))
                        ->items($series_combo),
                ])
                ->render();
        }

        return '';
    }

    public static function adminSimpleMenuBeforeEditV2(MenuItemEdit $menuItemEdit): string
    {
        if ($menuItemEdit->getType() === 'series') {
            $combo = self::adminSimpleMenuGetCombo();
            $menuItemEdit->setSelectLabel((string) array_search($menuItemEdit->getSelect(), $combo, true));

            if ($menuItemEdit->getSelect() === '-') {
                // All series
                $menuItemEdit->setLabel(__('All series'));
                $menuItemEdit->setDescription('');
                $menuItemEdit->setUrl($menuItemEdit->getUrl() . App::url()->getURLFor('series'));
            } else {
                // One specific serie
                $menuItemEdit->setLabel($menuItemEdit->getSelectLabel());
                $menuItemEdit->setDescription(sprintf(__('Recent posts for %s serie'), $menuItemEdit->getSelectLabel()));
                $menuItemEdit->setUrl($menuItemEdit->getUrl() . App::url()->getURLFor('serie', $menuItemEdit->getSelect()));
            }
        }

        return '';
    }

    /**
     * @param      ArrayObject<string, string>                                              $main     The main
     * @param      ArrayObject<string, array{title: string, items: array<string, string>}>  $sidebar  The sidebar
     * @param      MetaRecord|null                                                          $metaRecord     The post
     */
    public static function seriesField(ArrayObject $main, ArrayObject $sidebar, ?MetaRecord $metaRecord): string
    {
        $meta = App::meta();

        if (!empty($_POST['post_series'])) {
            $value = is_string($value = $_POST['post_series']) ? $value : '';
        } else {
            $post_meta = $metaRecord instanceof MetaRecord ? $metaRecord->strField('post_meta') : '';
            $value     = $metaRecord instanceof MetaRecord ? $meta->getMetaStr($post_meta, 'serie') : '';
        }

        $sidebar['metas-box']['items']['post_series'] = (new Para(null, 'h5'))
            ->items([
                (new Label(__('Series:'), Label::OUTSIDE_LABEL_BEFORE))
                    ->for('post_series')
                    ->class('s-series'),
            ])
            ->render() .
            (new Div('series-edit'))
            ->class('p s-series')
            ->items([
                (new Textarea('post_series', $value))
                    ->cols(20)
                    ->rows(3)
                    ->class('maximal'),
            ])
            ->render();

        return '';
    }

    /**
     * Store the series of an entry.
     *
     * @param   Cursor  $cursor        The current
     * @param   int     $post_id    The post identifier
     */
    public static function setSeries(Cursor $cursor, int $post_id): string
    {
        if ($post_id > 0 && isset($_POST['post_series'])) {
            $series = is_string($series = $_POST['post_series']) ? $series : '';
            $meta   = App::meta();
            $meta->delPostMeta($post_id, 'serie');

            foreach ($meta->splitMetaValues($series) as $serie) {
                $meta->setPostMeta($post_id, 'serie', $serie);
            }
        }

        return '';
    }

    /**
     * Add series actions.
     *
     * @param   ActionsPosts    $actionsPosts     The current action instance
     */
    public static function adminPostsActions(ActionsPosts $actionsPosts): string
    {
        $actionsPosts->addAction(
            [__('Series') => [__('Add series') => 'series_add']],
            BackendBehaviors::adminAddSeries(...)
        );

        if (App::auth()->check(App::auth()->makePermissions([
            App::auth()::PERMISSION_DELETE,
            App::auth()::PERMISSION_CONTENT_ADMIN,
        ]), App::blog()->id())) {
            $actionsPosts->addAction(
                [__('Series') => [__('Remove series') => 'series_remove']],
                BackendBehaviors::adminRemoveSeries(...)
            );
        }

        return '';
    }

    /**
     * Add series to entries.
     *
     * @param      ActionsPosts                 $actionsPosts     Actions
     * @param      ArrayObject<string, mixed>   $arrayObject   The post
     */
    public static function adminAddSeries(ActionsPosts $actionsPosts, ArrayObject $arrayObject): void
    {
        if (!empty($arrayObject['new_series'])) {
            $new_series = is_string($new_series = $arrayObject['new_series']) ? $new_series : '';
            $meta       = App::meta();
            $series     = $meta->splitMetaValues($new_series);
            $posts      = $actionsPosts->getRS();

            while ($posts->fetch()) {
                $post_id = $posts->intField('post_id');
                if ($post_id !== 0) {
                    // Get series for post
                    $post_meta = $meta->getMetadata([
                        'meta_type' => 'serie',
                        'post_id'   => $post_id,
                    ]);
                    $pm = [];
                    while ($post_meta->fetch()) {
                        $pm[] = $post_meta->strField('meta_id');
                    }

                    foreach ($series as $s) {
                        if (!in_array($s, $pm, true)) {
                            $meta->setPostMeta($post_id, 'serie', $s);
                        }
                    }
                }
            }

            App::backend()->notices()->addSuccessNotice(
                __(
                    'Serie has been successfully added to selected entries',
                    'Series have been successfully added to selected entries',
                    count($series)
                )
            );
            $actionsPosts->redirect(true, ['upd' => 1]);
        } else {
            $type = App::auth()->prefs()->get('interface')->getStr('serie_list_format', false) ?: 'more';

            $editor_series_options = [
                'meta_url' => App::backend()->url()->get('admin.plugin.' . My::id(), [
                    'm'     => 'serie_posts',
                    'serie' => '',
                ]),
                'list_type'           => $type,
                'text_confirm_remove' => __('Are you sure you want to remove this serie?'),
                'text_add_meta'       => __('Add a serie to this entry'),
                'text_choose'         => __('Choose from list'),
                'text_all'            => __('all series'),
                'text_separation'     => __('Enter series separated by comma'),
            ];

            $actionsPosts->beginPage(
                App::backend()->page()->breadcrumb(
                    [
                        Html::escapeHTML(App::blog()->name()) => '',
                        __('Entries')                         => $actionsPosts->getRedirection(true),
                        __('Add series to this selection')    => '',
                    ]
                ),
                App::backend()->page()->jsLoad('js/jquery/jquery.autocomplete.js') .
                    App::backend()->page()->jsMetaEditor() .
                    App::backend()->page()->jsJson('editor_series_options', $editor_series_options) .
                    App::backend()->page()->jsLoad('js/jquery/jquery.autocomplete.js') .
                    My::jsLoad('posts_actions.js') .
                    My::cssLoad('style.css')
            );

            echo (new Form('frm_new_series'))
                ->action($actionsPosts->getURI())
                ->method('post')
                ->items([
                    $actionsPosts->checkboxes(),
                    (new Div())
                        ->items([
                            (new Textarea('new_series'))
                                ->label(new Label(__('Series to add:'), Label::INSIDE_LABEL_AFTER))
                                ->cols(60)
                                ->rows(3),
                        ]),
                    (new Para())
                        ->items([
                            ...$actionsPosts->hiddenFields(),
                            App::nonce()->formNonce(),
                            (new Hidden('action', 'series_add')),
                            (new Submit(['save_series'], __('Save'))),
                        ]),
                ])
                ->render();

            $actionsPosts->endPage();
        }
    }

    /**
     * Remove series from entries.
     *
     * @param      ActionsPosts                 $actionsPosts     Actions
     * @param      ArrayObject<string, mixed>   $arrayObject   The post
     */
    public static function adminRemoveSeries(ActionsPosts $actionsPosts, ArrayObject $arrayObject): void
    {
        if (!empty($arrayObject['meta_id']) && App::auth()->check(App::auth()->makePermissions([
            App::auth()::PERMISSION_DELETE,
            App::auth()::PERMISSION_CONTENT_ADMIN,
        ]), App::blog()->id())) {
            $meta  = App::meta();
            $posts = $actionsPosts->getRS();
            while ($posts->fetch()) {
                $post_id = $posts->intField('post_id');
                if ($post_id !== 0 && is_array($_POST['meta_id'])) {
                    foreach ($_POST['meta_id'] as $v) {
                        $v = is_string($v) ? $v : '';
                        if ($v !== '') {
                            $meta->delPostMeta($post_id, 'serie', $v);
                        }
                    }
                }
            }

            App::backend()->notices()->addSuccessNotice(
                __(
                    'Serie has been successfully removed from selected entries',
                    'Series have been successfully removed from selected entries',
                    is_countable($_POST['meta_id']) ? count($_POST['meta_id']) : 0
                )
            );

            $actionsPosts->redirect(true, ['upd' => 1]);
        } else {
            $meta   = App::meta();
            $series = [];

            foreach ($actionsPosts->getIDs() as $id) {
                $post_series = $meta->getMetadata([
                    'meta_type' => 'serie',
                    'post_id'   => (int) $id,
                ])->toStatic()->rows();

                foreach ($post_series as $v) {
                    $meta_id = isset($v['meta_id']) && is_string($meta_id = $v['meta_id']) ? $meta_id : '';
                    if ($meta_id !== '') {
                        if (isset($series[$meta_id])) {
                            $series[$meta_id]++;
                        } else {
                            $series[$meta_id] = 1;
                        }
                    }
                }
            }

            if ($series === []) {
                throw new Exception(__('No series for selected entries'));
            }

            $actionsPosts->beginPage(
                App::backend()->page()->breadcrumb(
                    [
                        Html::escapeHTML(App::blog()->name())            => '',
                        __('Entries')                                    => App::backend()->url()->get('admin.posts'),
                        __('Remove selected series from this selection') => '',
                    ]
                )
            );
            $posts_count = is_countable($_POST['entries']) ? count($_POST['entries']) : 0;

            $list = [];
            $i    = 0;
            foreach ($series as $name => $number) {
                $label  = sprintf($posts_count === $number ? '<strong>%s</strong>' : '%s', Html::escapeHTML($name));
                $list[] = (new Para())
                    ->items([
                        (new Checkbox(['meta_id[]', 'meta_id-' . ++$i]))
                            ->value(Html::escapeHTML($name))
                            ->label(new Label($label, Label::INSIDE_TEXT_AFTER)),
                    ]);
            }

            echo (new Form('frm_rem_series'))
                ->action($actionsPosts->getURI())
                ->method('post')
                ->items([
                    $actionsPosts->checkboxes(),
                    (new Div())
                        ->items([
                            (new Para())
                                ->items([
                                    (new Text(null, __('Following series have been found in selected entries:'))),
                                ]),
                            ...$list,
                        ]),
                    (new Para())
                        ->items([
                            ...$actionsPosts->hiddenFields(),
                            App::nonce()->formNonce(),
                            (new Hidden('action', 'series_remove')),
                            (new Submit(['rem_series'], __('ok'))),
                        ]),
                ])
                ->render();

            $actionsPosts->endPage();
        }
    }

    public static function postHeaders(): string
    {
        $type = App::auth()->prefs()->get('interface')->getStr('serie_list_format', false) ?: 'more';

        $editor_series_options = [
            'meta_url' => App::backend()->url()->get('admin.plugin.' . My::id(), [
                'm'     => 'serie_posts',
                'serie' => '',
            ]),
            'list_type'           => $type,
            'text_confirm_remove' => __('Are you sure you want to remove this serie?'),
            'text_add_meta'       => __('Add a serie to this entry'),
            'text_choose'         => __('Choose from list'),
            'text_all'            => __('all series'),
            'text_separation'     => __('Enter series separated by comma'),
        ];

        return
            App::backend()->page()->jsJson('editor_series_options', $editor_series_options) .
            App::backend()->page()->jsLoad('js/jquery/jquery.autocomplete.js') .
            My::jsLoad('post.js') .
            My::cssLoad('style.css');
    }

    public static function adminPostEditor(string $editor = '', string $context = ''): string
    {
        if (($editor !== 'dcLegacyEditor' && $editor !== 'dcCKEditor') || $context !== 'post') {
            return '';
        }

        $serie_url = App::blog()->url() . App::url()->getURLFor('serie');

        if ($editor === 'dcLegacyEditor') {
            return
                App::backend()->page()->jsJson('legacy_editor_series', [
                    'serie' => [
                        'title'     => __('Serie'),
                        'url'       => $serie_url,
                        'icon'      => urldecode(App::backend()->page()->getPF(My::id() . '/icon.svg')),
                        'icon_dark' => urldecode(App::backend()->page()->getPF(My::id() . '/icon-dark.svg')),
                    ],
                ]) .
                My::jsLoad('legacy-post.js');
        }

        return
            App::backend()->page()->jsJson('ck_editor_series', [
                'serie_title' => __('Serie'),
                'serie_url'   => $serie_url,
            ]);
    }

    /**
     * @param      ArrayObject<int, array{name:string, url:string, button:string}>  $arrayObject  The extra plugins
     * @param      string                                                           $context       The context
     */
    public static function ckeditorExtraPlugins(ArrayObject $arrayObject, string $context): string
    {
        if ($context !== 'post') {
            return '';
        }

        $arrayObject[] = [
            'name'   => 'dcseries',
            'button' => 'dcSeries',
            'url'    => urldecode(App::config()->adminUrl() . App::backend()->page()->getPF(My::id() . '/js/ckeditor-series-plugin.js')),
        ];

        return '';
    }

    public static function adminBlogPreferencesForm(): string
    {
        $settings = My::settings();

        echo (new Fieldset('series_params'))
            ->legend((new Legend(__('Series'))))
            ->fields([
                (new Para())
                    ->items([
                        (new Checkbox('series_nav', $settings->getBool('series_nav')))
                            ->value(1)
                            ->label((new Label(__('Show navigation links between posts in the same series'), Label::INSIDE_TEXT_AFTER))),
                    ]),
            ])
            ->render();

        return '';
    }

    public static function adminBeforeBlogSettingsUpdate(): string
    {
        $settings = My::settings();
        $settings->put('series_nav', !empty($_POST['series_nav']), App::blogWorkspace()::NS_BOOL);

        return '';
    }

    public static function adminPreferencesForm(): string
    {
        $combo                 = [];
        $combo[__('Short')]    = 'more';
        $combo[__('Extended')] = 'all';

        $type = App::auth()->prefs()->get('interface')->getStr('serie_list_format');

        echo (new Fieldset('series_prefs'))
            ->legend((new Legend(__('Series'))))
            ->fields([
                (new Para())
                    ->items([
                        (new Select('user_serie_list_format'))
                            ->label(new Label(__('Series list format:'), Label::INSIDE_LABEL_BEFORE))
                            ->default($type)
                            ->items($combo),
                    ]),
            ])
            ->render();

        return '';
    }

    public static function adminUserForm(?MetaRecord $metaRecord): string
    {
        $user_id = $metaRecord instanceof MetaRecord ? $metaRecord->strField('user_id') : '';

        if ($user_id !== '') {
            $combo                 = [];
            $combo[__('Short')]    = 'more';
            $combo[__('Extended')] = 'all';

            $type = App::userPreferences()->createFromUser($user_id)->get('interface')->getStr('serie_list_format');

            echo (new Fieldset('series_prefs'))
                ->legend((new Legend(__('Series'))))
                ->fields([
                    (new Para())
                        ->items([
                            (new Select('user_serie_list_format'))
                                ->label(new Label(__('Series list format:'), Label::INSIDE_LABEL_BEFORE))
                                ->default($type)
                                ->items($combo),
                        ]),
                ])
                ->render();
        }

        return '';
    }

    public static function setSerieListFormat(): string
    {
        $type = isset($_POST['user_serie_list_format']) && is_string($type = $_POST['user_serie_list_format']) ? $type : 'more';

        App::auth()->prefs()->get('interface')->put(
            'serie_list_format',
            $type,
            UserWorkspaceInterface::WS_STRING
        );

        return '';
    }

    public static function setSerieListFormatUser(Cursor $cursor, string $user_id): string
    {
        if ($user_id !== '') {
            $type = isset($_POST['user_serie_list_format']) && is_string($type = $_POST['user_serie_list_format']) ? $type : 'more';

            App::userPreferences()->createFromUser($user_id)->get('interface')->put(
                'serie_list_format',
                $type,
                UserWorkspaceInterface::WS_STRING,
                ignore_value: true
            );
        }

        return '';
    }
}
