/**
 * SYCS Main Entry Point (Modularized)
 */

import { t, formatMessage, applyHighlighting, getAvatarElement, getSkeletonLoader } from './modules/utils.js';
import { api } from './modules/api.js';
import { showToast, updateMyStatus, loadOnlineUsers } from './modules/ui.js';
import { renderMessageNode } from './modules/message.js';
import { loadThreads, loadGroupThreads, loadMessages, loadGroupMessages, updateFavoriteStatus } from './modules/chat.js';
import { refreshDmIfOpen } from './modules/dm.js';
import { initSocket, socket } from './modules/socket.js';
import { initNotifications, showBrowserNotification, requestNotificationPermission, updateTabBadge, resetTabBadge, trackUnread, clearUnread } from './modules/notifications.js';

// --- Emoji Picker state ---
let emojiPickerTarget = null;

// --- Global State ---
let currentThreadId = parseInt(window.SYCS_CONFIG.currentThreadId) || 1;
let currentThreadCreatorId = window.SYCS_CONFIG.currentThreadCreatorId;
let isGroupChat = window.SYCS_CONFIG.isGroupChat || false;
const currentUserId = window.SYCS_CONFIG.currentUserId;
const currentUserName = window.SYCS_CONFIG.currentUserName;
const currentUserTheme = window.SYCS_CONFIG.currentUserTheme;

// --- Selection Mode State ---
let isSelectionMode = false;
let selectedMessageIds = new Set();
let lastSelectedMessageId = null;
let isSendingMessage = false;

// Export globals for HTML onclick handlers
window.switchThread = switchThread;
window.sendMessage = sendMessage;
window.toggleSelectionMode = toggleSelectionMode;
window.selectAllMessages = selectAllMessages;
window.deselectAllMessages = deselectAllMessages;
window.deleteSelectedMessages = deleteSelectedMessages;
window.cancelReply = cancelReply;
window.toggleSidebar = (f) => import('./modules/ui.js').then(m => m.toggleSidebar(f));
window.toggleThreadBrowser = () => import('./modules/ui.js').then(m => m.toggleThreadBrowser());
window.toggleAdvancedSearch = () => import('./modules/ui.js').then(m => m.toggleAdvancedSearch());
window.toggleSearch = (s) => import('./modules/ui.js').then(m => m.toggleSearch(s));
window.toggleHeaderMenu = (trigger) => {
    if (!(trigger instanceof Element)) return;
    const header = trigger.closest(".chat-header");
    const menu = header?.querySelector(".mobile-header-menu");
    if (!header || !menu) return;

    if (!menu.dataset.populated) {
        const desktopActions = header.querySelector(".desktop-header-actions");
        desktopActions?.querySelectorAll(":scope > *").forEach(action => {
            const clone = action.cloneNode(true);
            clone.removeAttribute("id");
            clone.querySelectorAll("[id]").forEach(element => element.removeAttribute("id"));
            menu.appendChild(clone);
        });
        menu.dataset.populated = "true";
    }

    document.querySelectorAll(".mobile-header-menu:not([hidden])").forEach(openMenu => {
        if (openMenu !== menu) {
            openMenu.hidden = true;
            const openTrigger = openMenu.parentElement?.querySelector(".mobile-header-menu-btn");
            openTrigger?.setAttribute("aria-expanded", "false");
        }
    });

    menu.hidden = !menu.hidden;
    trigger.setAttribute("aria-expanded", String(!menu.hidden));
};
window.updateMyStatus = (s) => import('./modules/ui.js').then(m => m.updateMyStatus(s));
window.searchMessages = () => import('./modules/chat.js').then(m => m.searchMessages());
window.toggleFavorite = () => import('./modules/chat.js').then(m => m.toggleFavorite(currentThreadId));
window.showProfileModal = () => import('./modules/ui.js').then(m => {
    m.showModal("profile-modal");
    window.loadPersistedProfileInputs();
});
window.showAttachmentGallery = () => import('./modules/ui.js').then(m => m.showAttachmentGallery());
window.showPinnedMessages = () => import('./modules/ui.js').then(m => m.showPinnedMessages());
window.toggleGPS = () => import('./modules/ui.js').then(m => m.toggleGPS());
window.toggleMap = () => import('./modules/ui.js').then(m => m.toggleMap());
window.changeLang = (l) => import('./modules/ui.js').then(m => m.changeLang(l));
window.closeModal = (id) => import('./modules/ui.js').then(m => m.closeModal(id));
window.editCurrentThread = () => import('./modules/chat.js').then(m => m.editCurrentThread());
window.deleteCurrentThread = () => import('./modules/chat.js').then(m => m.deleteCurrentThread());
window.openMediaUploadModal = () => import('./modules/ui.js').then(m => m.showModal("media-upload-modal"));
window.closeMediaUploadModal = () => import('./modules/ui.js').then(m => m.closeMediaUploadModal());
window.submitMediaUpload = () => import('./modules/ui.js').then(m => m.submitMediaUpload());
window.switchSidebarTab = (t) => import('./modules/chat.js').then(m => m.switchSidebarTab(t));
window.switchTab = (t) => import('./modules/ui.js').then(m => m.switchTab(t));
window.createThread = () => import('./modules/chat.js').then(m => m.createThread());
window.toggleOnlineUsers = () => import('./modules/ui.js').then(m => m.toggleOnlineUsers());
window.setTheme = (t) => import('./modules/ui.js').then(m => m.setTheme(t));
window.toggleMute = () => import('./modules/ui.js').then(m => m.toggleMute());
window.showAddFriendModal = () => import('./modules/friends.js').then(m => m.showAddFriendModal());
window.loadFriends = () => import('./modules/friends.js').then(m => m.loadFriends());
window.searchUsers = () => import('./modules/friends.js').then(m => m.searchUsers());
window.sendFriendRequest = (id) => import('./modules/friends.js').then(m => m.sendFriendRequest(id));
window.showPendingRequestsModal = () => import('./modules/friends.js').then(m => m.showPendingRequestsModal());
window.handleFriendRequest = (id, a) => import('./modules/friends.js').then(m => m.handleFriendRequest(id, a));
window.showBlockedModal = () => import('./modules/friends.js').then(m => m.showBlockedModal());
window.unblockUser = (id) => import('./modules/friends.js').then(m => m.unblockUser(id));
window.switchToDm = (id, n) => import('./modules/dm.js').then(m => m.switchToDm(id, n));
window.backToHub = () => import('./modules/dm.js').then(m => m.backToHub());
window.sendDm = () => import('./modules/dm.js').then(m => m.sendDm());
window.blockCurrentPartner = () => import('./modules/dm.js').then(m => m.blockCurrentPartner());
window.handleDmInputKey = (e) => import('./modules/dm.js').then(m => m.handleDmInputKey(e));
window.handleTyping = () => import('./modules/dm.js').then(m => m.handleTyping());
window.previewAvatar = (i) => import('./modules/profile.js').then(m => m.previewAvatar(i));
window.removeAvatarPreview = () => import('./modules/profile.js').then(m => m.removeAvatarPreview());
window.updatePreviewBanner = (c) => import('./modules/profile.js').then(m => m.updatePreviewBanner(c));
window.previewBannerImage = (i) => import('./modules/profile.js').then(m => m.previewBannerImage(i));
window.removeBannerPreview = () => import('./modules/profile.js').then(m => m.removeBannerPreview());
window.updatePreviewLayout = (l) => import('./modules/profile.js').then(m => m.updatePreviewLayout(l));
window.updateAccentColor = (c) => import('./modules/profile.js').then(m => m.updateAccentColor(c));
window.updatePreviewBio = (b) => import('./modules/profile.js').then(m => m.updatePreviewBio(b));
window.updatePreviewStatus = (s) => import('./modules/profile.js').then(m => m.updatePreviewStatus(s));
window.loadPersistedProfileInputs = () => import('./modules/profile.js').then(m => m.loadPersistedProfileInputs());
window.persistProfileInput = (id, v) => import('./modules/profile.js').then(m => m.persistProfileInput(id, v));
window.saveProfile = () => import('./modules/profile.js').then(m => m.saveProfile());
window.saveThreadSettings = () => import('./modules/chat.js').then(m => m.saveThreadSettings());
window.showGroupCreationDialog = () => import('./modules/chat.js').then(m => m.showGroupCreationDialog());
window.submitGroupCreation = () => import('./modules/chat.js').then(m => m.submitGroupCreation());
window.installPWA = () => import('./modules/ui.js').then(m => m.installPWA());
window.dismissInstallBanner = () => import('./modules/ui.js').then(m => m.dismissInstallBanner());
window.startMeeting = () => import('./modules/ui.js').then(m => m.startMeeting());
window.showUserProfile = (id) => import('./modules/ui.js').then(m => m.showUserProfile(id));
window.handleMediaUploadFiles = (f) => import('./modules/ui.js').then(m => m.handleMediaUploadFiles(f));
window.cancelDmUpload = () => import('./modules/ui.js').then(m => m.cancelDmUpload());
window.handleInputKey = handleInputKey;
window.cancelUpload = cancelUpload;
window.closeEmojiPicker = closeEmojiPicker;
window.toggleReactionPicker = toggleReactionPicker;
window.requestNotificationPermission = requestNotificationPermission;

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    initApp();
    setupEventListeners();

    document.addEventListener("click", event => {
        if (!(event.target instanceof Element)) return;
        const openMenu = event.target.closest(".mobile-header-menu");
        const trigger = event.target.closest(".mobile-header-menu-btn");
        if (!openMenu && !trigger) {
            document.querySelectorAll(".mobile-header-menu:not([hidden])").forEach(menu => {
                menu.hidden = true;
                menu.parentElement?.querySelector(".mobile-header-menu-btn")?.setAttribute("aria-expanded", "false");
            });
        } else if (openMenu) {
            const triggerForMenu = openMenu.parentElement?.querySelector(".mobile-header-menu-btn");
            openMenu.hidden = true;
            triggerForMenu?.setAttribute("aria-expanded", "false");
        }
    });

    document.addEventListener("keydown", event => {
        if (event.key !== "Escape") return;
        document.querySelectorAll(".mobile-header-menu:not([hidden])").forEach(menu => {
            menu.hidden = true;
            menu.parentElement?.querySelector(".mobile-header-menu-btn")?.setAttribute("aria-expanded", "false");
        });
    });
});

async function initApp() {
    // Apply Theme
    let themeToApply = localStorage.getItem('sycs_theme');
    if (!themeToApply && currentUserTheme && typeof currentUserTheme === 'object' && currentUserTheme.theme) {
        themeToApply = currentUserTheme.theme;
    }
    if (themeToApply) {
        import('./modules/ui.js').then(m => m.setTheme(themeToApply, false));
    }

    const threadList = document.getElementById("thread-list");
    if (threadList) {
        loadThreads(th => switchThread(th.id, th.name, th.creator_id));
        if (window.SYCS_CONFIG.isGroupChat) {
            import('./modules/chat.js').then(m => m.switchSidebarTab('groups'));
        }
        const initialName = document.getElementById("current-thread-name")?.innerText.replace(/^[#👥]\s*/, "") || "general";
        switchThread(currentThreadId, initialName, currentThreadCreatorId, isGroupChat);
    }
    
    initSocket(currentUserId, {
        onConnectError: (error) => {
            console.warn('Realtime server is unreachable. Some features may be limited.');
            // Only show toast once to avoid spamming
            if (!window._socketErrorShown) {
                showToast('Connection Error', 'Realtime server is offline. Notifications and live updates are disabled.', 'error');
                window._socketErrorShown = true;
            }
        },
        onConnect: () => {
            console.log('Connected to realtime server');
            window._socketErrorShown = false;
            resetTabBadge();
        },
        onNewMessage: (data) => {
            const container = document.getElementById("message-container");
            if (container && data.threadId == currentThreadId) {
                loadMessages(currentThreadId, container, {currentUserName, currentUserId}, getMessageCallbacks());
            }
            // Show notification if it's not from current user
            if (data.userId != currentUserId) {
                showBrowserNotification(`New message in ${data.threadName || 'Thread'}`, {
                    body: `${data.username}: ${data.content}`,
                    tag: `thread-${data.threadId}`
                });
                
                // Track unread thread
                trackUnread(data.threadId);
                
                // Also update tab badge if window is not focused
                if (document.visibilityState !== 'visible') {
                    updateTabBadge();
                }
            }
        },
        onNewGroupMessage: (data) => {
            const container = document.getElementById("message-container");
            // If the currently viewed group thread matches the incoming message, refresh immediately
            if (container && isGroupChat && data.groupThreadId == currentThreadId) {
                loadGroupMessages(currentThreadId, container, {currentUserName, currentUserId}, getMessageCallbacks());
            } else if (data.userId != currentUserId) {
                // Otherwise show notification and track unread
                showBrowserNotification(`New message in ${data.groupName || 'Group'}`, {
                    body: `${data.username}: ${data.content}`,
                    tag: `group-${data.groupThreadId}`
                });
                trackUnread(`group-${data.groupThreadId}`);
                if (document.visibilityState !== 'visible') {
                    updateTabBadge();
                }
            }
        },
        onNewDm: (data) => {
            // If the DM conversation with this sender is currently open, refresh messages immediately
            refreshDmIfOpen(data);

            // Only show notification if it's not from the current user
            if (data.senderId != currentUserId && data.userId != currentUserId) {
                const isDmPaneOpen = document.getElementById("dm-pane")?.classList.contains("active");
                const currentOpenDmId = window.currentDmPartnerId;
                const senderId = data.senderId ?? data.userId;

                // Show browser notification only if DM pane is not open for this sender
                if (!isDmPaneOpen || currentOpenDmId != senderId) {
                    showBrowserNotification(`New DM from ${data.username}`, {
                        body: data.content,
                        tag: `dm-${senderId}`
                    });
                    if (document.visibilityState !== 'visible') {
                        updateTabBadge();
                    }
                }
            }
        }
    });

    // Initialize Notifications & SW
    initNotifications();

    // Load online users
    loadOnlineUsers();
    setInterval(loadOnlineUsers, 30000);

    // Reset badge when window gets focus
    window.addEventListener('focus', () => {
        resetTabBadge();
    });
}

function setupEventListeners() {
    const resolveArgs = (element, event) => {
        const values = element.dataset.actionArgs ? JSON.parse(element.dataset.actionArgs) : [];
        return values.map(value => {
            if (value === "@event") return event;
            if (value === "@element") return element;
            if (value === "@value") return element.value;
            if (value === "@files") return element.files;
            if (value === "true") return true;
            if (value === "false") return false;
            return value;
        });
    };

    const actions = {
        closeDialog: id => document.getElementById(id)?.close(),
        clickElement: id => document.getElementById(id)?.click(),
        navigate: path => window.location.assign(path),
        toggleMeetingMic: () => window.meetingManager?.toggleMic(),
        toggleMeetingVideo: () => window.meetingManager?.toggleVideo(),
        toggleMeetingScreen: () => window.meetingManager?.toggleScreenShare(),
        leaveMeeting: () => window.meetingManager?.leave(),
        refreshLocation: () => window.locationManager?.getCurrentLocation(),
        searchOnEnter: event => {
            if (event.key === "Enter" && !event.isComposing && event.keyCode !== 229) {
                event.preventDefault();
                window.searchMessages();
            }
        },
    };

    const dispatch = (element, event, attribute) => {
        if (element.matches("a")) event.preventDefault();
        if (element.dataset.stopPropagation === "true") event.stopPropagation();
        const names = element.dataset[attribute].split(/\s+/).filter(Boolean);
        const args = resolveArgs(element, event);
        for (const name of names) {
            const action = actions[name] || window[name];
            if (typeof action === "function") action(...args);
        }
    };

    document.addEventListener("click", event => {
        if (!(event.target instanceof Element)) return;
        const element = event.target.closest("[data-action]");
        if (element) dispatch(element, event, "action");
    });

    for (const [eventType, attribute] of [
        ["keydown", "keydownAction"],
        ["input", "inputAction"],
        ["change", "changeAction"],
    ]) {
        document.addEventListener(eventType, event => {
            if (!(event.target instanceof Element)) return;
            const element = event.target.closest(`[data-${attribute.replace(/[A-Z]/g, match => `-${match.toLowerCase()}`)}]`);
            if (element) dispatch(element, event, attribute);
        });
    }

    // Nav Tabs
    document.querySelectorAll(".nav-item").forEach(item => {
        item.addEventListener("click", () => {
            const tab = item.dataset.tab;
            if (tab) {
                import('./modules/ui.js').then(m => m.switchTab(tab));
            }
        });
    });

    // Widget Tabs
    document.querySelectorAll(".widget-tab").forEach(tab => {
        tab.addEventListener("click", () => {
            const widget = tab.dataset.widget;
            if (widget) {
                import('./modules/ui.js').then(m => m.switchWidget(widget));
            }
        });
    });

    // Fallback for browsers without closedby support (e.g. Safari)
    if (!('closedBy' in HTMLDialogElement.prototype)) {
        document.addEventListener('click', (event) => {
            const dialog = event.target.closest('dialog[closedby="any"]');
            if (!dialog) return;

            // When clicking the backdrop, the event target is the dialog element itself.
            if (event.target !== dialog) return;

            const rect = dialog.getBoundingClientRect();
            const isDialogContent = (
                rect.top <= event.clientY &&
                event.clientY <= rect.top + rect.height &&
                rect.left <= event.clientX &&
                event.clientX <= rect.left + rect.width
            );

            if (isDialogContent) return;

            // Clicked outside dialog content (backdrop), close the dialog
            if (typeof dialog.close === "function") {
                dialog.close();
            }
        });
    }

    // メッセージ選択のイベントデリゲーション
    const container = document.getElementById("message-container");
    if (container) {
        container.addEventListener("click", (e) => {
            if (!isSelectionMode) return;

            // アクションボタン、リンク、添付画像、オーディオ、ビデオ、テキスト選択中は無視
            if (e.target.closest(".msg-action-btn") || 
                e.target.closest("a") || 
                e.target.closest(".preview-img") || 
                e.target.closest("audio") || 
                e.target.closest("video") ||
                window.getSelection().toString() !== "") {
                return;
            }

            // Shiftキー有無にかかわらず、自分のメッセージエリア全体をクリック対象にする
            // ※ container.addEventListener の時点で .message-wrapper.my-message を必須としているため
            // wrapper は常に自分のメッセージ
            const wrapper = e.target.closest(".message-wrapper.my-message");
            if (!wrapper) {
                // Shiftキーを押しながら他人のメッセージをクリックした場合も、
                // 最後に選択した自分のメッセージとの範囲選択を試みる
                const otherWrapper = e.target.closest(".message-wrapper");
                if (!otherWrapper || !e.shiftKey || lastSelectedMessageId === null) return;

                e.preventDefault();

                const allWrappers = Array.from(container.querySelectorAll(".message-wrapper"));
                const currentIdx = allWrappers.indexOf(otherWrapper);
                const lastWrapper = container.querySelector(`#message-${lastSelectedMessageId}`);
                const lastIdx = allWrappers.indexOf(lastWrapper);

                if (currentIdx !== -1 && lastIdx !== -1) {
                    const start = Math.min(currentIdx, lastIdx);
                    const end = Math.max(currentIdx, lastIdx);

                    for (let i = start; i <= end; i++) {
                        const wrap = allWrappers[i];
                        const cb = wrap.querySelector(".message-select-checkbox");
                        if (cb) {
                            cb.checked = true;
                            const id = parseInt(cb.value);
                            selectedMessageIds.add(id);
                            wrap.classList.add("selected");
                        }
                    }
                    updateSelectionUI();
                }
                return;
            }

            // デフォルトのチェックボックスの挙動とイベント干渉を防ぎ、JS一元管理のためpreventDefaultを実行
            e.preventDefault();

            const checkbox = wrapper.querySelector(".message-select-checkbox");
            const msgId = checkbox ? parseInt(checkbox.value) : null;

            if (e.shiftKey && lastSelectedMessageId !== null) {
                // Shiftキー範囲選択
                // 全てのメッセージ行（自分と他人両方）を対象にインデックス範囲を特定する
                const allWrappers = Array.from(container.querySelectorAll(".message-wrapper"));
                const currentIdx = allWrappers.indexOf(wrapper);
                const lastWrapper = container.querySelector(`#message-${lastSelectedMessageId}`);
                const lastIdx = allWrappers.indexOf(lastWrapper);

                if (currentIdx !== -1 && lastIdx !== -1) {
                    const start = Math.min(currentIdx, lastIdx);
                    const end = Math.max(currentIdx, lastIdx);
                    // 今回クリックしたメッセージが自分のメッセージで、かつ選択状態ならその反対をターゲット状態とする。
                    // 他人のメッセージをクリックした場合はデフォルトで「選択（true）」とする。
                    const targetState = checkbox ? !checkbox.checked : true;

                    for (let i = start; i <= end; i++) {
                        const wrap = allWrappers[i];
                        const cb = wrap.querySelector(".message-select-checkbox");
                        if (cb) {
                            cb.checked = targetState;
                            const id = parseInt(cb.value);
                            if (targetState) {
                                selectedMessageIds.add(id);
                                wrap.classList.add("selected");
                            } else {
                                selectedMessageIds.delete(id);
                                wrap.classList.remove("selected");
                            }
                        }
                    }
                }
            } else {
                // 通常選択（Shiftキーなし）：チェックボックスがない場合はスキップ
                if (!checkbox) return;

                checkbox.checked = !checkbox.checked;
                if (checkbox.checked) {
                    selectedMessageIds.add(msgId);
                    wrapper.classList.add("selected");
                } else {
                    selectedMessageIds.delete(msgId);
                    wrapper.classList.remove("selected");
                }
                lastSelectedMessageId = msgId;
            }

            updateSelectionUI();
        });
    }
}

function getMessageCallbacks() {
    return {
        onReply: (id, name, text) => {
            document.getElementById("reply-bar").classList.add("active");
            document.getElementById("reply-target-name").innerText = name;
            document.getElementById("reply-preview-text").innerText = text;
            window.replyToId = id;
            document.getElementById("msg-input")?.focus();
        },

        onPin: async (messageId) => {
            const res = await api("toggle_pin", "POST", { message_id: messageId });
            if (res && res.success) {
                loadMessages(
                    currentThreadId,
                    document.getElementById("message-container"),
                    { currentUserName, currentUserId },
                    getMessageCallbacks()
                );
                showToast(t("pin", "ピン留め"), t("pin_toggled", "ピン状態を変更しました"), "success");
            }
        },

        onReact: (event, messageId) => {
            toggleReactionPicker(event, messageId);
        },

        onEdit: async (message, isDm) => {
            const wrapper = document.getElementById("message-" + message.id);
            if (!wrapper) return;
            const contentDiv = wrapper.querySelector(".message-content");
            if (!contentDiv) return;

            const original = message.content || "";
            const textarea = document.createElement("textarea");
            textarea.className = "chat-input edit-inline-input";
            textarea.value = original;
            textarea.rows = 2;
            textarea.style.width = "100%";
            textarea.style.marginTop = "4px";

            const btnRow = document.createElement("div");
            btnRow.style.display = "flex";
            btnRow.style.gap = "6px";
            btnRow.style.marginTop = "4px";

            const saveBtn = document.createElement("button");
            saveBtn.className = "btn-primary";
            saveBtn.style.fontSize = "0.75rem";
            saveBtn.style.padding = "4px 10px";
            saveBtn.textContent = t("save", "保存");
            saveBtn.addEventListener("click", async () => {
                const newContent = textarea.value.trim();
                if (!newContent) return;
                const payload = isDm
                    ? { dm_id: message.id, content: newContent }
                    : { message_id: message.id, content: newContent };
                const res = await api("edit_message", "POST", payload);
                if (res && res.success) {
                    loadMessages(
                        currentThreadId,
                        document.getElementById("message-container"),
                        { currentUserName, currentUserId },
                        getMessageCallbacks()
                    );
                }
            });

            const cancelBtn = document.createElement("button");
            cancelBtn.className = "btn-secondary";
            cancelBtn.style.fontSize = "0.75rem";
            cancelBtn.style.padding = "4px 10px";
            cancelBtn.textContent = t("cancel", "キャンセル");
            cancelBtn.addEventListener("click", () => {
                loadMessages(
                    currentThreadId,
                    document.getElementById("message-container"),
                    { currentUserName, currentUserId },
                    getMessageCallbacks()
                );
            });

            btnRow.appendChild(saveBtn);
            btnRow.appendChild(cancelBtn);
            contentDiv.replaceChildren(textarea, btnRow);
            textarea.focus();
        },

        onDelete: async (messageId) => {
            if (!confirm(t("delete_confirm", "このメッセージを削除してもよろしいですか？"))) return;
            const res = await api("delete_message", "POST", { message_id: messageId });
            if (res && res.success) {
                loadMessages(
                    currentThreadId,
                    document.getElementById("message-container"),
                    { currentUserName, currentUserId },
                    getMessageCallbacks()
                );
            }
        },

        onShowProfile: async (userId, username) => {
            import('./modules/ui.js').then(m => m.showModal("profile-modal"));
            const res = await api(`get_user_profile&user_id=${userId}`);
            if (res && !res.error) {
                const modal = document.getElementById("profile-modal");
                if (!modal) return;
                const nameEl = modal.querySelector("#profile-display-name, .profile-username, [data-field='username']");
                if (nameEl) nameEl.textContent = res.username || username;
                const bioEl = modal.querySelector("#profile-bio-display, .profile-bio, [data-field='bio']");
                if (bioEl) bioEl.textContent = res.bio || "";
            }
        },

        onToggleReaction: async (messageId, emoji) => {
            const res = await api("toggle_reaction", "POST", { message_id: messageId, emoji });
            if (res && res.success) {
                const container = document.getElementById("message-container");
                if (isGroupChat) {
                    loadGroupMessages(currentThreadId, container, {currentUserName, currentUserId}, getMessageCallbacks());
                } else {
                    loadMessages(currentThreadId, container, {currentUserName, currentUserId}, getMessageCallbacks());
                }
            }
        }
    };
}

async function switchThread(id, name, creatorId, isGroup = false) {
    toggleSelectionMode(false);
    id = parseInt(id);
    currentThreadId = id;
    currentThreadCreatorId = creatorId || 0;
    isGroupChat = isGroup;

    // ui モジュールや他モジュールがアクセスできるよう SYCS_CONFIG も更新
    window.SYCS_CONFIG.currentThreadId = id;
    window.SYCS_CONFIG.currentThreadCreatorId = creatorId || 0;
    window.SYCS_CONFIG.isGroupChat = isGroup;

    document.getElementById("current-thread-name").innerText = (isGroup ? "👥 " : "# ") + name;
    
    const container = document.getElementById("message-container");
    if (isGroup) {
        await loadGroupMessages(id, container, {currentUserName, currentUserId}, getMessageCallbacks());
    } else {
        await loadMessages(id, container, {currentUserName, currentUserId}, getMessageCallbacks());
    }
    
    await updateFavoriteStatus(id);
    
    // Clear unread state
    clearUnread(id);
    
    // Update Sidebar focus
    document.querySelectorAll(".thread-item").forEach(item => {
        const isThisItem = item.dataset.id == id && 
                         ((isGroup && item.textContent.includes("👥")) || (!isGroup && item.textContent.includes("#")));
        item.classList.toggle("active", isThisItem);
    });
}

function cancelReply() {
    document.getElementById("reply-bar").classList.remove("active");
    window.replyToId = null;
}

function cancelUpload() {
    const preview = document.getElementById("upload-preview");
    if (preview) preview.style.display = "none";
    window.pendingFile = null;
}

function handleInputKey(event) {
    if (event.key === "Enter" && !event.shiftKey) {
        event.preventDefault();
        if (event.isComposing || event.keyCode === 229) return;
        sendMessage();
    }
}

/**
 * リアクションピッカーを表示/非表示する
 */
function toggleReactionPicker(event, messageId) {
    event.stopPropagation();
    closeEmojiPicker();

    const emojis = ["👍", "❤️", "😂", "😮", "😢", "🎉", "🔥", "👀", "✅", "🙏"];

    const picker = document.createElement("div");
    picker.id = "emoji-picker-popup";
    picker.style.cssText = `
        position: fixed;
        background: var(--bg-secondary, #1e1e2e);
        border: 1px solid var(--border-color, #3a3a5c);
        border-radius: 12px;
        padding: 8px;
        display: flex;
        gap: 4px;
        flex-wrap: wrap;
        max-width: 200px;
        z-index: 9999;
        box-shadow: 0 8px 32px rgba(0,0,0,0.5);
    `;

    const rect = event.target.getBoundingClientRect();
    picker.style.left = Math.min(rect.left, window.innerWidth - 220) + "px";
    picker.style.top = (rect.top - 60) + "px";

    emojis.forEach(emoji => {
        const btn = document.createElement("button");
        btn.textContent = emoji;
        btn.style.cssText = "background:none; border:none; font-size:1.3rem; cursor:pointer; padding:4px; border-radius:6px; transition: transform 0.1s;";
        btn.addEventListener("mouseenter", () => btn.style.transform = "scale(1.3)");
        btn.addEventListener("mouseleave", () => btn.style.transform = "scale(1)");
        btn.addEventListener("click", async (e) => {
            e.stopPropagation();
            closeEmojiPicker();
            const res = await api("toggle_reaction", "POST", { message_id: messageId, emoji });
            if (res && res.success) {
                const container = document.getElementById("message-container");
                if (isGroupChat) {
                    loadGroupMessages(currentThreadId, container, {currentUserName, currentUserId}, getMessageCallbacks());
                } else {
                    loadMessages(currentThreadId, container, {currentUserName, currentUserId}, getMessageCallbacks());
                }
            }
        });
        picker.appendChild(btn);
    });

    document.body.appendChild(picker);
    emojiPickerTarget = messageId;

    // 外側クリックで閉じる
    setTimeout(() => {
        document.addEventListener("click", closeEmojiPicker, { once: true });
    }, 0);
}

function closeEmojiPicker() {
    const picker = document.getElementById("emoji-picker-popup");
    if (picker) picker.remove();
    emojiPickerTarget = null;
}

async function sendMessage() {
    if (isSendingMessage) return;
    const input = document.getElementById("msg-input");
    const content = input.value.trim();
    if (!content && !window.pendingFile) return;

    // 送信前に状態を確保（キャンセル後に使えるよう先にキャプチャ）
    const replyToId = window.replyToId || null;
    const replyUsername = replyToId ? document.getElementById("reply-target-name")?.innerText : null;
    const pendingFile = window.pendingFile || null;

    // ─── 楽観的UI更新: APIを待たず即座に仮メッセージを表示 ───
    const tempId = "temp-" + Date.now();
    const container = document.getElementById("message-container");
    const m = {
        id: tempId,
        thread_id: isGroupChat ? null : currentThreadId,
        group_thread_id: isGroupChat ? currentThreadId : null,
        user_id: currentUserId,
        username: currentUserName,
        avatar_url: window.SYCS_CONFIG?.currentUserAvatar || null,
        status: window.SYCS_CONFIG?.currentUserStatus || 'online',
        content: content,
        attachment_path: null,
        reply_to_id: replyToId,
        reply_username: replyUsername,
        is_pinned: 0,
        is_edited: 0,
        reactions: [],
        children: [],
        created_at: new Date().toLocaleString('sv-SE').substring(0, 19)
    };

    // 入力欄を即時クリア（体感速度向上）
    input.value = "";
    cancelReply();
    cancelUpload();

    // 仮メッセージをDOMに追加し「送信中」スタイルを適用
    renderMessageNode(m, container, {currentUserName, currentUserId}, getMessageCallbacks());
    const tempEl = document.getElementById("message-" + tempId);
    if (tempEl) tempEl.classList.add("message-pending");
    container.scrollTop = container.scrollHeight;
    // ────────────────────────────────────────────────────────

    // バックグラウンドでAPIリクエスト実行
    const formData = new FormData();
    if (isGroupChat) {
        formData.append("group_thread_id", currentThreadId);
    } else {
        formData.append("thread_id", currentThreadId);
    }
    formData.append("content", content);
    if (replyToId) formData.append("reply_to_id", replyToId);
    if (pendingFile) formData.append("attachment", pendingFile);

    isSendingMessage = true;
    const sendButton = document.getElementById("send-message-btn");
    if (sendButton) sendButton.disabled = true;
    try {
        const res = await api("send_message", "POST", formData);

        if (res && res.success) {
            // 成功: 仮メッセージIDを本物のIDに差し替え、送信中スタイルを解除
            if (tempEl) {
                tempEl.id = "message-" + res.id;
                tempEl.classList.remove("message-pending");
            }
        } else {
            // 失敗: 仮メッセージをエラー状態にする
            _markMessageFailed(tempEl, content, pendingFile, replyToId);
        }
    } catch (e) {
        // 通信エラー: 同様にエラー状態にする
        _markMessageFailed(tempEl, content, pendingFile, replyToId);
    } finally {
        isSendingMessage = false;
        if (sendButton) sendButton.disabled = false;
    }
}

/**
 * 仮メッセージを「送信失敗」状態に変更し、再送信バナーを表示する
 */
function _markMessageFailed(el, content, pendingFile, replyToId) {
    if (!el) return;
    el.classList.remove("message-pending");
    el.classList.add("message-failed");

    const banner = document.createElement("div");
    banner.className = "message-failed-banner";
    banner.append("⚠️ 送信に失敗しました。 ");
    const retry = document.createElement("span");
    retry.textContent = "再送信";
    retry.style.textDecoration = "underline";
    banner.appendChild(retry);
    banner.addEventListener("click", () => {
        el.remove();
        // 入力欄にテキストを戻して再送信を促す
        const input = document.getElementById("msg-input");
        if (input) {
            input.value = content;
            input.focus();
        }
        if (replyToId) window.replyToId = replyToId;
    });

    const info = el.querySelector(".message-info");
    if (info) info.appendChild(banner);
}

// キーボードショートカット
document.addEventListener("keydown", (e) => {
    // Alt+P: ピン留めメッセージ表示
    if (e.altKey && e.key === "p") {
        e.preventDefault();
        window.showPinnedMessages();
    }
    // Alt+Shift+?: キーボードショートカット一覧
    if (e.altKey && e.shiftKey && e.key === "?") {
        e.preventDefault();
        import('./modules/ui.js').then(m => m.showModal("keyboard-shortcuts-modal"));
    }
    // Esc: アクティブなモーダルを閉じる
    if (e.key === "Escape") {
        closeEmojiPicker();
    }
    // /: 検索フォーカス
    if (e.key === "/" && !e.ctrlKey && !e.metaKey) {
        const activeEl = document.activeElement;
        if (activeEl && (activeEl.tagName === "TEXTAREA" || activeEl.tagName === "INPUT")) return;
        e.preventDefault();
        document.getElementById("search-input")?.focus();
    }
});

function toggleSelectionMode(force) {
    isSelectionMode = force !== undefined ? force : !isSelectionMode;

    const container = document.getElementById("message-container");
    const inputWrapper = document.getElementById("normal-input-wrapper");
    const actionBar = document.getElementById("selection-action-bar");
    const selectBtn = document.getElementById("select-messages-btn");

    if (!container || !inputWrapper || !actionBar || !selectBtn) return;

    if (isSelectionMode) {
        container.classList.add("selection-mode");
        inputWrapper.style.display = "none";
        actionBar.style.display = "flex";
        selectBtn.classList.add("active");
        selectedMessageIds.clear();
        lastSelectedMessageId = null;
        updateSelectionUI();
    } else {
        container.classList.remove("selection-mode");
        inputWrapper.style.display = "flex";
        actionBar.style.display = "none";
        selectBtn.classList.remove("active");

        // 全てのチェックボックスの選択を解除
        container.querySelectorAll(".message-select-checkbox").forEach(cb => {
            cb.checked = false;
        });
        container.querySelectorAll(".message-wrapper").forEach(w => {
            w.classList.remove("selected");
        });
        selectedMessageIds.clear();
        lastSelectedMessageId = null;
    }
}

function updateSelectionUI() {
    const countSpan = document.getElementById("selected-count");
    const deleteBtn = document.getElementById("delete-selected-btn");
    if (!countSpan || !deleteBtn) return;

    const count = selectedMessageIds.size;
    const template = t("selected_count", "{count} selected");
    countSpan.textContent = template.replace("{count}", count);

    deleteBtn.disabled = count === 0;
}

function selectAllMessages() {
    const container = document.getElementById("message-container");
    if (!container) return;

    container.querySelectorAll(".message-select-checkbox").forEach(cb => {
        cb.checked = true;
        const msgId = parseInt(cb.value);
        selectedMessageIds.add(msgId);

        const wrapper = cb.closest(".message-wrapper");
        if (wrapper) wrapper.classList.add("selected");
    });
    updateSelectionUI();
}

function deselectAllMessages() {
    const container = document.getElementById("message-container");
    if (!container) return;

    container.querySelectorAll(".message-select-checkbox").forEach(cb => {
        cb.checked = false;
        const wrapper = cb.closest(".message-wrapper");
        if (wrapper) wrapper.classList.remove("selected");
    });
    selectedMessageIds.clear();
    lastSelectedMessageId = null;
    updateSelectionUI();
}

async function deleteSelectedMessages() {
    if (selectedMessageIds.size === 0) return;

    if (!confirm(t("delete_selected_confirm", "選択したメッセージを削除してもよろしいですか？"))) {
        return;
    }

    const idsArray = Array.from(selectedMessageIds);
    const res = await api("delete_messages", "POST", { message_ids: idsArray.join(",") });

    if (res && res.success) {
        showToast(t("success", "成功"), t("deleted_selected_success", "選択したメッセージを削除しました"), "success");
        toggleSelectionMode(false);

        // メッセージを再ロード
        const container = document.getElementById("message-container");
        if (isGroupChat) {
            loadGroupMessages(currentThreadId, container, {currentUserName, currentUserId}, getMessageCallbacks());
        } else {
            loadMessages(currentThreadId, container, {currentUserName, currentUserId}, getMessageCallbacks());
        }
    }
}
