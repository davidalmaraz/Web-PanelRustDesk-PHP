<?php $this->extend('layouts/app'); ?>

<?php $this->section('content'); ?>
<div id="dashboard-root" class="page">
    <div class="page-header">
        <div>
            <h1 class="page-title"><?= esc(lang('Panel.dash_title')) ?></h1>
            <p class="page-subtitle"><?= esc(lang('Panel.dash_subtitle')) ?></p>
        </div>
        <div class="page-actions">
            <button type="button" class="btn btn-secondary" id="dash-refresh">
                <svg class="icon" aria-hidden="true"><use href="#i-refresh"></use></svg>
                <span><?= esc(lang('Panel.common_refresh')) ?></span>
            </button>
        </div>
    </div>

    <div id="dash-error" hidden></div>

    <section class="stats-grid" id="stats-grid" aria-label="<?= esc(lang('Panel.dash_stats_aria'), 'attr') ?>" aria-live="polite">
        <?php for ($i = 0; $i < 4; $i++): ?>
            <article class="stat-card card" aria-hidden="true">
                <div class="stat-head">
                    <span class="skeleton skeleton-circle"></span>
                    <span class="skeleton skeleton-text skeleton-text-sm"></span>
                </div>
                <span class="skeleton skeleton-value"></span>
                <span class="skeleton skeleton-text skeleton-text-sm"></span>
            </article>
        <?php endfor; ?>
    </section>

    <div class="dash-grid">
        <div class="dash-col">
            <section class="card" aria-labelledby="recent-devices-title">
                <div class="card-header">
                    <div>
                        <h2 class="card-title" id="recent-devices-title"><?= esc(lang('Panel.dash_recent_devices')) ?></h2>
                        <p class="card-subtitle"><?= esc(lang('Panel.dash_recent_devices_sub')) ?></p>
                    </div>
                    <a class="btn btn-ghost btn-sm" href="<?= esc(base_url('panel/devices'), 'attr') ?>">
                        <span><?= esc(lang('Panel.common_view_all')) ?></span>
                        <svg class="icon icon-sm" aria-hidden="true"><use href="#i-chevron-right"></use></svg>
                    </a>
                </div>
                <div class="card-body-flush" id="recent-devices">
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th scope="col"><?= esc(lang('Panel.common_device')) ?></th>
                                    <th scope="col"><?= esc(lang('Panel.common_id')) ?></th>
                                    <th scope="col"><?= esc(lang('Panel.common_os')) ?></th>
                                    <th scope="col"><?= esc(lang('Panel.common_status')) ?></th>
                                    <th scope="col"><?= esc(lang('Panel.common_last_seen')) ?></th>
                                    <th scope="col"><span class="sr-only"><?= esc(lang('Panel.common_actions')) ?></span></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php for ($i = 0; $i < 4; $i++): ?>
                                    <tr class="skeleton-row" aria-hidden="true">
                                        <td><span class="skeleton skeleton-text"></span><span class="skeleton skeleton-text skeleton-text-sm"></span></td>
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
                </div>
            </section>

            <section class="card guide-card" aria-labelledby="guide-title">
                <div class="card-header">
                    <div>
                        <h2 class="card-title" id="guide-title"><?= esc(lang('Panel.dash_guide_title')) ?></h2>
                        <p class="card-subtitle"><?= esc(lang('Panel.dash_guide_subtitle')) ?></p>
                    </div>
                </div>
                <div class="card-body guide-body">
                    <ol class="steps">
                        <li>
                            <span class="step-num" aria-hidden="true">1</span>
                            <div>
                                <strong><?= esc(lang('Panel.dash_guide_step1_title')) ?></strong>
                                <p><?= esc(lang('Panel.dash_guide_step1_text')) ?></p>
                            </div>
                        </li>
                        <li>
                            <span class="step-num" aria-hidden="true">2</span>
                            <div>
                                <strong><?= esc(lang('Panel.dash_guide_step2_title')) ?></strong>
                                <p><?= lang('Panel.dash_guide_step2_text') ?></p>
                                <div class="copy-field">
                                    <label class="sr-only" for="guide-api-url"><?= esc(lang('Panel.common_api_url')) ?></label>
                                    <input class="input mono" id="guide-api-url" type="text" readonly value="">
                                    <button type="button" class="btn btn-secondary btn-sm" id="guide-copy-url">
                                        <svg class="icon icon-sm" aria-hidden="true"><use href="#i-copy"></use></svg>
                                        <span><?= esc(lang('Panel.common_copy_url')) ?></span>
                                    </button>
                                </div>
                            </div>
                        </li>
                        <li>
                            <span class="step-num" aria-hidden="true">3</span>
                            <div>
                                <strong><?= esc(lang('Panel.dash_guide_step3_title')) ?></strong>
                                <p><?= esc(lang('Panel.dash_guide_step3_text')) ?></p>
                            </div>
                        </li>
                    </ol>
                    <div class="guide-actions">
                        <button type="button" class="btn btn-secondary btn-sm" id="guide-copy-instructions">
                            <svg class="icon icon-sm" aria-hidden="true"><use href="#i-copy"></use></svg>
                            <span><?= esc(lang('Panel.dash_guide_copy_instructions')) ?></span>
                        </button>
                    </div>
                    <p class="hint guide-threshold">
                        <?= lang('Panel.dash_guide_threshold_before') ?>
                        <span id="guide-threshold">—</span><?= esc(lang('Panel.dash_guide_threshold_after')) ?>
                        <span id="guide-last-heartbeat">—</span>.
                    </p>
                </div>
            </section>
        </div>

        <aside class="dash-col">
            <section class="card" aria-labelledby="recent-audits-title">
                <div class="card-header">
                    <div>
                        <h2 class="card-title" id="recent-audits-title"><?= esc(lang('Panel.dash_recent_audits')) ?></h2>
                        <p class="card-subtitle"><?= esc(lang('Panel.dash_recent_audits_sub')) ?></p>
                    </div>
                    <a class="btn btn-ghost btn-sm" href="<?= esc(base_url('panel/audit'), 'attr') ?>">
                        <span><?= esc(lang('Panel.dash_view_all_audit')) ?></span>
                        <svg class="icon icon-sm" aria-hidden="true"><use href="#i-chevron-right"></use></svg>
                    </a>
                </div>
                <div class="card-body" id="recent-audits">
                    <?php for ($i = 0; $i < 4; $i++): ?>
                        <div class="feed-item" aria-hidden="true">
                            <span class="skeleton skeleton-circle"></span>
                            <div class="feed-content">
                                <span class="skeleton skeleton-text"></span>
                                <span class="skeleton skeleton-text skeleton-text-sm"></span>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>
            </section>
        </aside>
    </div>
</div>
<?php $this->endSection(); ?>

<?php $this->section('scripts'); ?>
<?php $this->endSection(); ?>
