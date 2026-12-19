<?php $this->extend('layouts/app'); ?>

<?php $this->section('content'); ?>
<div id="addressbook-root" class="page">
    <div class="page-header">
        <div>
            <h1 class="page-title"><?= esc(lang('Panel.ab_title')) ?></h1>
            <p class="page-subtitle"><?= esc(lang('Panel.ab_subtitle')) ?></p>
        </div>
        <div class="page-actions">
            <button type="button" class="btn btn-primary" id="ab-import">
                <svg class="icon" aria-hidden="true"><use href="#i-addressbook"></use></svg>
                <span><?= esc(lang('Panel.ab_import')) ?></span>
            </button>
            <button type="button" class="btn btn-secondary" id="ab-refresh">
                <svg class="icon" aria-hidden="true"><use href="#i-refresh"></use></svg>
                <span><?= esc(lang('Panel.common_refresh')) ?></span>
            </button>
        </div>
    </div>

    <section class="card ab-sync" aria-labelledby="ab-sync-title">
        <span class="ab-sync-icon" aria-hidden="true">
            <svg class="icon" aria-hidden="true"><use href="#i-addressbook"></use></svg>
        </span>
        <div class="ab-sync-body">
            <h2 class="ab-sync-title" id="ab-sync-title"><?= esc(lang('Panel.ab_sync_title')) ?></h2>
            <p class="ab-sync-text">
                <?= esc(lang('Panel.ab_sync_text')) ?>
            </p>
        </div>
    </section>

    <section class="card tags-card" aria-labelledby="tags-title">
        <div class="card-header">
            <div>
                <h2 class="card-title" id="tags-title"><?= esc(lang('Panel.ab_tags_title')) ?></h2>
                <p class="card-subtitle"><?= esc(lang('Panel.ab_tags_subtitle')) ?></p>
            </div>
        </div>
        <div class="card-body">
            <form id="tag-add-form" class="tag-add-form">
                <div class="field">
                    <label for="tag-name"><?= esc(lang('Panel.ab_tag_name_label')) ?></label>
                    <input class="input" id="tag-name" name="name" type="text" maxlength="64" required placeholder="<?= esc(lang('Panel.ab_tag_name_placeholder'), 'attr') ?>">
                </div>
                <div class="field tag-color-field">
                    <label for="tag-color"><?= esc(lang('Panel.ab_tag_color_label')) ?></label>
                    <input class="color-input" id="tag-color" name="color" type="color" value="#1E88E5">
                </div>
                <button type="submit" class="btn btn-primary" id="tag-add-submit">
                    <svg class="icon" aria-hidden="true"><use href="#i-plus"></use></svg>
                    <span><?= esc(lang('Panel.ab_tag_add')) ?></span>
                </button>
            </form>
            <div id="tags-list" aria-live="polite">
                <div class="skeleton-row" aria-hidden="true">
                    <span class="skeleton skeleton-text"></span>
                    <span class="skeleton skeleton-text skeleton-text-sm"></span>
                </div>
            </div>
        </div>
    </section>

    <section class="card" aria-labelledby="peers-title">
        <div class="card-header">
            <div>
                <h2 class="card-title" id="peers-title"><?= esc(lang('Panel.ab_peers_title')) ?></h2>
                <p class="card-subtitle"><?= esc(lang('Panel.ab_peers_subtitle')) ?></p>
            </div>
        </div>
        <div class="devices-toolbar" role="search" aria-label="<?= esc(lang('Panel.ab_search_aria'), 'attr') ?>">
            <div class="search-field">
                <svg class="icon" aria-hidden="true"><use href="#i-search"></use></svg>
                <label class="sr-only" for="peers-q"><?= esc(lang('Panel.ab_search_label')) ?></label>
                <input type="search" id="peers-q" name="q" placeholder="<?= esc(lang('Panel.ab_search_placeholder'), 'attr') ?>" autocomplete="off">
            </div>
        </div>
        <div class="table-wrap" id="peers-table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col"><?= esc(lang('Panel.common_alias')) ?></th>
                        <th scope="col"><?= esc(lang('Panel.common_id')) ?></th>
                        <th scope="col"><?= esc(lang('Panel.common_hostname')) ?></th>
                        <th scope="col"><?= esc(lang('Panel.ab_platform')) ?></th>
                        <th scope="col"><?= esc(lang('Panel.common_tags')) ?></th>
                        <th scope="col"><?= esc(lang('Panel.common_note')) ?></th>
                        <th scope="col"><span class="sr-only"><?= esc(lang('Panel.common_actions')) ?></span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php for ($i = 0; $i < 5; $i++): ?>
                        <tr class="skeleton-row" aria-hidden="true">
                            <td><span class="skeleton skeleton-text"></span><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                            <td><span class="skeleton skeleton-text"></span></td>
                            <td><span class="skeleton skeleton-text"></span></td>
                            <td><span class="skeleton skeleton-text"></span></td>
                            <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                            <td><span class="skeleton skeleton-text"></span></td>
                            <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                        </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
        </div>
        <div id="peers-pagination"></div>
    </section>
</div>
<?php $this->endSection(); ?>

<?php $this->section('scripts'); ?>
<?php $this->endSection(); ?>
