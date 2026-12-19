<?php $this->extend('layouts/app'); ?>

<?php $this->section('content'); ?>
<div id="devices-root" class="page">
    <div class="page-header">
        <div>
            <h1 class="page-title"><?= esc(lang('Panel.dev_title')) ?></h1>
            <p class="page-subtitle"><?= esc(lang('Panel.dev_subtitle')) ?></p>
        </div>
        <div class="page-actions">
            <button type="button" class="btn btn-secondary" id="devices-import-ab">
                <svg class="icon" aria-hidden="true"><use href="#i-addressbook"></use></svg>
                <span><?= esc(lang('Panel.dev_import_ab')) ?></span>
            </button>
            <button type="button" class="btn btn-secondary" id="devices-refresh">
                <svg class="icon" aria-hidden="true"><use href="#i-refresh"></use></svg>
                <span><?= esc(lang('Panel.common_refresh')) ?></span>
            </button>
        </div>
    </div>

    <div class="card devices-toolbar" role="search" aria-label="<?= esc(lang('Panel.dev_filters_aria'), 'attr') ?>">
        <div class="search-field">
            <svg class="icon" aria-hidden="true"><use href="#i-search"></use></svg>
            <label class="sr-only" for="devices-q"><?= esc(lang('Panel.common_search_devices')) ?></label>
            <input type="search" id="devices-q" name="q" placeholder="<?= esc(lang('Panel.dev_search_placeholder'), 'attr') ?>" autocomplete="off">
        </div>
        <div class="segmented" role="group" aria-label="<?= esc(lang('Panel.dev_filter_status_aria'), 'attr') ?>">
            <button type="button" class="segmented-btn is-active" data-status="all" aria-pressed="true"><?= esc(lang('Panel.common_all')) ?></button>
            <button type="button" class="segmented-btn" data-status="online" aria-pressed="false"><?= esc(lang('Panel.common_online')) ?></button>
            <button type="button" class="segmented-btn" data-status="offline" aria-pressed="false"><?= esc(lang('Panel.common_offline')) ?></button>
        </div>
        <div class="toolbar-spacer"></div>
    </div>

    <section class="card" aria-labelledby="devices-table-title">
        <h2 class="sr-only" id="devices-table-title"><?= esc(lang('Panel.dev_list_title')) ?></h2>
        <div class="table-wrap" id="devices-table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th scope="col"><?= esc(lang('Panel.common_device')) ?></th>
                        <th scope="col"><?= esc(lang('Panel.common_id')) ?></th>
                        <th scope="col"><?= esc(lang('Panel.common_hostname')) ?></th>
                        <th scope="col"><?= esc(lang('Panel.common_os')) ?></th>
                        <th scope="col"><?= esc(lang('Panel.common_last_seen')) ?></th>
                        <th scope="col"><?= esc(lang('Panel.common_status')) ?></th>
                        <th scope="col"><span class="sr-only"><?= esc(lang('Panel.common_actions')) ?></span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php for ($i = 0; $i < 6; $i++): ?>
                        <tr class="skeleton-row" aria-hidden="true">
                            <td><span class="skeleton skeleton-text"></span><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                            <td><span class="skeleton skeleton-text"></span></td>
                            <td><span class="skeleton skeleton-text"></span></td>
                            <td><span class="skeleton skeleton-text"></span></td>
                            <td><span class="skeleton skeleton-text"></span></td>
                            <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                            <td><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
                        </tr>
                    <?php endfor; ?>
                </tbody>
            </table>
        </div>
        <div id="devices-pagination"></div>
    </section>
</div>
<?php $this->endSection(); ?>

<?php $this->section('scripts'); ?>
<?php $this->endSection(); ?>
