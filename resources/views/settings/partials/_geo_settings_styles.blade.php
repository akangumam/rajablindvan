<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
     integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
     crossorigin=""/>
<style>
.settings-page-layout {
    display: flex;
    gap: 20px;
    padding: 20px;
    align-items: flex-start;
}

.settings-page-sidebar {
    flex: 0 0 280px;
    background: #ffffff;
    border: 1px solid #e4e4e7;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
    height: fit-content;
}

.settings-page-sidebar-header {
    padding: 18px 20px;
    border-bottom: 1px solid #e4e4e7;
}

.settings-page-sidebar-title {
    margin: 0;
    font-size: 18px;
    font-weight: 600;
    color: #18181b;
}

.settings-page-menu {
    list-style: none;
    padding: 0;
    margin: 0;
}

.settings-page-menu-item {
    border-bottom: 1px solid #f4f4f5;
}

.settings-page-menu-item:last-child {
    border-bottom: none;
}

.settings-page-menu-link {
    display: flex;
    align-items: center;
    padding: 14px 18px;
    text-decoration: none;
    color: #3f3f46;
    font-size: 14px;
    transition: background-color 0.15s ease, color 0.15s ease;
}

.settings-page-menu-link:hover {
    background: #f4f4f5;
    color: #18181b;
}

.settings-page-menu-link.active {
    background: #eff6ff;
    color: #1d4ed8;
    font-weight: 600;
}

.settings-page-content {
    flex: 1;
    min-width: 0;
    background: #ffffff;
    border: 1px solid #e4e4e7;
    border-radius: 10px;
    padding: 24px 28px;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
}

.settings-page-content-header {
    margin-bottom: 20px;
    padding-bottom: 18px;
    border-bottom: 1px solid #e4e4e7;
}

.settings-header-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
}

.settings-page-content-title {
    font-size: 22px;
    font-weight: 600;
    color: #18181b;
    margin: 0 0 4px 0;
    letter-spacing: -0.01em;
}

.settings-page-content-subtitle {
    margin: 0;
    font-size: 13.5px;
    color: #71717a;
}

.settings-table-wrap {
    border: 1px solid #e4e4e7;
    border-radius: 10px;
    overflow: hidden;
    background: #ffffff;
}

.settings-table-wrap .compact-data-table thead th {
    background: #fafafa;
    color: #52525b;
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.03em;
    border-bottom: 1px solid #e4e4e7;
    padding: 12px 16px;
    white-space: nowrap;
}

.settings-table-wrap .compact-data-table tbody td {
    padding: 14px 16px;
    vertical-align: middle;
    border-bottom: 1px solid #f4f4f5;
    color: #27272a;
    font-size: 14px;
}

.settings-table-wrap .compact-data-table tbody tr:last-child td {
    border-bottom: none;
}

.geo-item-cell {
    display: flex;
    align-items: center;
    gap: 12px;
    min-width: 190px;
}

.geo-item-icon {
    width: 38px;
    height: 38px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    flex-shrink: 0;
}

.geo-item-icon.is-location {
    background: #eff6ff;
    color: #2563eb;
    border: 1px solid #dbeafe;
}

.geo-item-icon.is-place {
    background: #fff7ed;
    color: #ea580c;
    border: 1px solid #ffedd5;
}

.geo-item-name {
    font-size: 14px;
    font-weight: 600;
    color: #18181b;
    line-height: 1.35;
}

.geo-item-code {
    display: inline-flex;
    align-items: center;
    padding: 1px 7px;
    margin-left: 6px;
    border-radius: 6px;
    border: 1px solid #e4e4e7;
    background: #f4f4f5;
    color: #52525b;
    font-size: 11.5px;
    font-weight: 500;
}

.geo-address-cell {
    color: #52525b;
    font-size: 13.5px;
    line-height: 1.45;
    min-width: 180px;
}

.geo-address-empty {
    color: #a1a1aa;
    font-style: italic;
}

.shadcn-coord-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 10px;
    border-radius: 6px;
    border: 1px solid #e4e4e7;
    background: #fafafa;
    color: #18181b;
    text-decoration: none;
    font-size: 12px;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    white-space: nowrap;
    transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
}

.shadcn-coord-link:hover {
    background: #f4f4f5;
    border-color: #d4d4d8;
    color: #1d4ed8;
    text-decoration: none;
}

.shadcn-coord-link i {
    color: #2563eb;
    font-size: 11px;
}

.no-coordinates {
    color: #a1a1aa;
    font-style: italic;
    font-size: 13px;
    white-space: nowrap;
}

.shadcn-btn-blue {
    background: #2563eb;
    color: #ffffff;
    border: 1px solid #2563eb;
}

.shadcn-btn-blue:hover {
    background: #1d4ed8;
    border-color: #1d4ed8;
    color: #ffffff;
}

.shadcn-btn-blue:focus-visible {
    box-shadow: 0 0 0 2px #ffffff, 0 0 0 4px #2563eb;
}

.shadcn-icon-close {
    width: 32px;
    height: 32px;
    border-radius: 6px;
    border: 1px solid transparent;
    background: transparent;
    color: #71717a;
    font-size: 20px;
    line-height: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background-color 0.15s ease, color 0.15s ease;
}

.shadcn-icon-close:hover {
    background: #f4f4f5;
    color: #18181b;
}

.alert {
    padding: 12px 16px;
    margin-bottom: 18px;
    border: 1px solid transparent;
    border-radius: 8px;
    font-size: 14px;
}

.alert-success {
    color: #166534;
    background-color: #f0fdf4;
    border-color: #bbf7d0;
}

/* Modal & Leaflet Map */
.modal {
    display: none;
    position: fixed;
    z-index: 9999;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    padding: 16px;
    background-color: rgba(9, 9, 11, 0.45);
    backdrop-filter: blur(2px);
    overflow: auto;
}

.modal.show {
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-content {
    background-color: #ffffff;
    margin: auto;
    padding: 0;
    border: 1px solid #e4e4e7;
    border-radius: 12px;
    width: 100%;
    max-width: 680px;
    box-shadow: 0 20px 50px rgba(15, 23, 42, 0.18);
    animation: slideDown 0.22s ease;
}

@keyframes slideDown {
    from {
        transform: translateY(-14px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

.modal-header {
    padding: 18px 22px;
    border-bottom: 1px solid #e4e4e7;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.modal-title {
    font-size: 17px;
    font-weight: 600;
    color: #18181b;
    margin: 0;
}

.modal-body {
    padding: 20px 22px;
}

.form-group {
    margin-bottom: 16px;
}

.form-label {
    display: block;
    margin-bottom: 6px;
    font-weight: 500;
    color: #18181b;
    font-size: 13.5px;
}

.form-label .required {
    color: #dc2626;
    font-weight: 600;
    margin-left: 2px;
}

.form-control {
    width: 100%;
    padding: 9px 12px;
    border: 1px solid #e4e4e7;
    border-radius: 8px;
    font-size: 14px;
    color: #18181b;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}

.form-control:focus {
    outline: none;
    border-color: #18181b;
    box-shadow: 0 0 0 2px rgba(24, 24, 27, 0.12);
}

.form-control.error {
    border-color: #dc2626;
    background-color: #fef2f2;
}

.form-control.error:focus {
    border-color: #dc2626;
    box-shadow: 0 0 0 2px rgba(220, 38, 38, 0.15);
}

.error-message {
    color: #dc2626;
    font-size: 12px;
    margin-top: 5px;
    display: none;
}

.error-message.show {
    display: block;
}

.modal-footer {
    padding: 14px 22px;
    border-top: 1px solid #e4e4e7;
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    background: #fafafa;
    border-bottom-left-radius: 12px;
    border-bottom-right-radius: 12px;
}

#map {
    width: 100%;
    height: 340px;
    border-radius: 8px;
    margin-bottom: 12px;
    border: 1px solid #e4e4e7;
}

.map-info {
    padding: 10px 12px;
    background: #f4f4f5;
    border: 1px solid #e4e4e7;
    border-radius: 8px;
    margin-bottom: 12px;
    font-size: 13px;
    color: #52525b;
}

.map-info i {
    margin-right: 6px;
    color: #2563eb;
}

.coordinates-display {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}

.coordinate-box {
    background: #fafafa;
    padding: 10px 12px;
    border-radius: 8px;
    border: 1px solid #e4e4e7;
    font-size: 12px;
}

.coordinate-label {
    color: #71717a;
    font-weight: 500;
    margin-bottom: 4px;
}

.coordinate-value {
    color: #18181b;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 13px;
}

@media (max-width: 991.98px) {
    .settings-page-layout {
        flex-direction: column;
        padding: 14px;
    }

    .settings-page-sidebar {
        flex: none;
        width: 100%;
    }

    .settings-page-content {
        width: 100%;
        padding: 20px 16px;
    }
}

@media (max-width: 640px) {
    .settings-header-bar {
        flex-direction: column;
        align-items: stretch;
    }

    .settings-header-bar .shadcn-btn {
        width: 100%;
    }

    .coordinates-display {
        grid-template-columns: 1fr;
    }
}
</style>
