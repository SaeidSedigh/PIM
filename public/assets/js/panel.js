(function ($) {
    'use strict';
    ///////////////////////////////////////////// MENU ITEMS
    const RIGHT_ICONS = {
        tasks:   '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>',
        alerts:  '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>',
        reports: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>',
        imports: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>',
        tools:   '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.6 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.6a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>',
    };

    const PanelUI = {
        /**
         * Fill #asideDynamicNavbar.
         *
         * items: [{
         *   id: 'tasks',
         *   label: 'Tasks',
         *   icon: 'tasks',
         *   href: '/panel/tasks',
         *   active: true,
         *   badge: 4,
         *   badgeColor: 'danger',
         *   onClick: function (e) { ... }   // optional
         * }]
         */
        setDynamicNav(items) {
            const $nav = $('#asideDynamicNavbar');
            const $bottom = $nav.find('.panel-collapse-bottom').detach();
            $nav.empty();

            (items || []).forEach((item) => {
                const $a = $('<a>')
                    .attr('href', item.href || '#')
                    .addClass('right-nav-item')
                    .toggleClass('active', !!item.active)
                    .attr('data-nav-id', item.id || '');

                if (item.icon && RIGHT_ICONS[item.icon]) {
                    $a.append(RIGHT_ICONS[item.icon]);
                }

                $a.append($('<span>').text(item.label || ''));

                if (item.badge !== undefined && item.badge !== null && item.badge !== '') {
                    $a.append(
                        $('<span>')
                            .addClass('right-badge bg-' + (item.badgeColor || 'danger') + ' text-white')
                            .text(item.badge)
                    );
                }

                if (typeof item.onClick === 'function') {
                    $a.on('click', function (e) {
                        e.preventDefault();
                        item.onClick(e);
                    });
                }

                $nav.append($a);
            });

            if ($bottom.length) {
                $nav.append($bottom);
            }
        },

        /** Update the notification bubble on #btnNotification. */
        setNotificationCount(count) {
            const $badge = $('#notificationBadge');
            if (count > 0) {
                $badge.text(count > 99 ? '99+' : count).show();
            } else {
                $badge.hide();
            }
        },

        /** Populate the sidebar + top bar initial from a user object. */
        setUser(username, initials) {
            const ini = (initials || (username || '').slice(0, 2) || '??').toUpperCase();
            $('#divUsernameShort').text(ini);
            $('#topBarAvatar').text(ini);
            $('#sidebarUsername').text(username || 'Guest');
        },

        /** Show/hide the notifications popover. */
        toggleNotifications(notifications) {
            let $panel = $('.panel-notifications');

            if ($panel.length === 0) {
                $panel = $('<div class="panel-notifications" role="dialog"></div>');
                $('body').append($panel);
            }

            if ($panel.hasClass('open')) {
                $panel.removeClass('open');
                return;
            }

            if (Array.isArray(notifications) && notifications.length > 0) {
                $panel.empty();
                notifications.forEach((n) => {
                    $panel.append(
                        $('<div class="notification-item"></div>')
                            .append($('<div class="fw-semibold"></div>').text(n.title || ''))
                            .append($('<div class="text-muted small"></div>').text(n.body || ''))
                    );
                });
            } else if ($panel.is(':empty')) {
                $panel.html('<div class="empty">No notifications</div>');
            }

            $panel.addClass('open');
        },

        initTopBar() {
            $('#btnNotification').on('click', (e) => {
                e.preventDefault();
                PanelUI.toggleNotifications(window.__panelNotifications || []);
            });

            $(document).on('click', (e) => {
                if (!$(e.target).closest('#btnNotification, .panel-notifications').length) {
                    $('.panel-notifications').removeClass('open');
                }
            });
        },
    };

    window.PanelUI = PanelUI;

    $(function () {
        PanelUI.initTopBar();
    });
    ///////////////////////////////////////////// NOTIFICATIONS
    const LEVEL_STYLES = {
        info:    { color: '#2563EB', icon: 'ℹ' },
        success: { color: '#16A34A', icon: '✓' },
        warning: { color: '#D97706', icon: '⚠' },
        danger:  { color: '#DC2626', icon: '✕' },
    };

    const relativeTime = (iso) => {
        if (!iso) return '';
        const diff = Math.floor((Date.now() - new Date(iso).getTime()) / 1000);
        if (diff < 60)      return 'just now';
        if (diff < 3600)    return Math.floor(diff / 60) + 'm ago';
        if (diff < 86400)   return Math.floor(diff / 3600) + 'h ago';
        return Math.floor(diff / 86400) + 'd ago';
    };

    PanelUI.toggleNotifications = function (notifications) {
        let $panel = $('.panel-notifications');

        if ($panel.length === 0) {
            $panel = $('<div class="panel-notifications" role="dialog"></div>');
            $('body').append($panel);
        }

        if ($panel.hasClass('open')) {
            $panel.removeClass('open');
            return;
        }

        $panel.empty();

        if (!Array.isArray(notifications) || notifications.length === 0) {
            $panel.html('<div class="empty">No notifications</div>');
        } else {
            notifications.forEach((n) => {
                const style = LEVEL_STYLES[n.level] || LEVEL_STYLES.info;
                const $item = $('<div class="notification-item"></div>')
                    .toggleClass('unread', !n.read)
                    .attr('data-id', n.id);

                const $row = $('<div class="d-flex gap-2 align-items-start"></div>');
                $row.append(
                    $('<span class="notification-icon"></span>')
                        .css({ color: style.color, 'font-weight': 700 })
                        .text(style.icon)
                );

                const $body = $('<div class="flex-grow-1"></div>');
                $body.append($('<div class="fw-semibold small"></div>').text(n.title || ''));
                if (n.body) {
                    $body.append($('<div class="text-muted small"></div>').text(n.body));
                }
                if (n.createdAt) {
                    $body.append(
                        $('<div class="text-muted" style="font-size:.7rem;"></div>')
                            .text(relativeTime(n.createdAt))
                    );
                }

                $row.append($body);
                $item.append($row);

                if (n.link) {
                    $item.css('cursor', 'pointer').on('click', () => {
                        window.location.href = n.link;
                    });
                }

                $panel.append($item);
            });
        }

        $panel.addClass('open');
    };

})(jQuery);