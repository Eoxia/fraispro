<?php
/* Copyright (C) 2026 Eoxia
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 */

/**
 * \file    view/frontend/drafts.php
 * \ingroup fraispro
 * \brief   PWA App view to list pending scanned receipts (drafts)
 */

// Load Dolibarr environment
$res = 0;
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
}
$tmp = empty($_SERVER['SCRIPT_FILENAME']) ? '' : $_SERVER['SCRIPT_FILENAME'];
$tmp2 = realpath(__FILE__);
$i = strlen($tmp) - 1;
$j = strlen($tmp2) - 1;
while ($i > 0 && $j > 0 && isset($tmp[$i]) && isset($tmp2[$j]) && $tmp[$i] == $tmp2[$j]) {
	$i--;
	$j--;
}
if (!$res && $i > 0 && file_exists(substr($tmp, 0, ($i + 1))."/main.inc.php")) {
	$res = @include substr($tmp, 0, ($i + 1))."/main.inc.php";
}
if (!$res && file_exists("../../../../main.inc.php")) {
	$res = @include "../../../../main.inc.php";
}
if (!$res) {
	die("Include of main fails");
}

require_once DOL_DOCUMENT_ROOT . '/core/class/html.form.class.php';
dol_include_once('/fraispro/lib/fraispro.lib.php');
dol_include_once('/fraispro/class/fraispro_receipt.class.php');

global $conf, $db, $langs, $user;

$action = GETPOST('action', 'aZ09');
$id = GETPOSTINT('id');

// Security check
if (!isModEnabled('fraispro') || !$user->hasRight('fraispro', 'receipt', 'read')) {
    accessforbidden();
}

$permissiontoadd = $user->hasRight('fraispro', 'receipt', 'write');
$permissiontodelete = $user->hasRight('fraispro', 'receipt', 'delete');

if ($action == 'delete' && !empty($id)) {
    $receipt = new FraisproReceipt($db);
    if ($receipt->fetch($id) > 0) {
        if (!$receipt->isDeletable($user)) {
            accessforbidden();
        }

        $deletedRef = !empty($receipt->ref) ? $receipt->ref : '(PROV' . $receipt->id . ')';
        $res = $receipt->delete($user);
        if ($res > 0) {
            setEventMessages("Le reçu " . $deletedRef . " a été supprimé.", null, 'mesgs');
        } else {
            setEventMessages($receipt->error, $receipt->errors, 'errors');
        }
    }
    header("Location: ?");
    exit;
}

if ($action == 'uploadPhoto' || $action == 'upload_media') {
    $subDir = fraisproCheckMediaBlockFolder($user);

    if (fraisproStoreReceiptFiles($subDir)) {
        // Return HTML for refreshGallery
        $sanitizedRef = dol_escape_htmltag($subDir);

        // Get ALL images in directory to preserve gallery navigation, the one just sent is the first
        $urls = fraisproGetReceiptPhotoUrls($subDir);
        $thumbUrl = $urls[0] ?? '';
        $urlsJson = json_encode($urls);
        
        $html = '<div id="gallery-' . $sanitizedRef . '" class="draft-left linked-medias" style="display: flex; align-items: center; gap: 15px;">';
        $html .= '  <div class="fast-upload-options" data-from-type="fraispro" data-from-subdir="' . $sanitizedRef . '"></div>';
        $html .= '  <div class="saturne-media-gallery">';
        $html .= '    <img src="' . $thumbUrl . '&v=' . time() . '" class="open-media-editor-as-gallery" data-json="' . htmlspecialchars($urlsJson, ENT_QUOTES, 'UTF-8') . '" style="cursor: pointer; width: 60px; height: 60px; object-fit: cover; border-radius: 8px;" alt="Reçu">';
        $html .= '  </div>';
        $html .= '</div>';
        
        print $html;
    } else {
        print json_encode(['success' => false, 'error' => 'Upload failed']);
    }
    exit;
}

$langs->loadLangs(['fraispro@fraispro', 'projects']);

if ($action == 'save_traitement' && !empty($id)) {
    $receipt = new FraisproReceipt($db);
    if ($receipt->fetch($id, null, 0, 1) > 0) {
        if (!$receipt->isReachable($user, 'write')) {
            accessforbidden();
        }

        $isAjax = GETPOSTINT('ajax') > 0;
        $isSending = GETPOSTISSET('send');
        if ($isSending && !fraisproCanFillExpenseReportOf($user, (int) $receipt->fk_user_creat)) {
            accessforbidden();
        }

        $db->begin();
        $isSaved = $receipt->lockUnsent();
        if ($isSaved) {
            // The reference is not read: the folder of the files is named after it
            $receipt->date_receipt = GETPOST('date_receipt', 'alpha');
            $receipt->description = GETPOST('description', 'restricthtml');
            $receipt->fk_project = (GETPOST('fk_project', 'int') > 0 ? GETPOST('fk_project', 'int') : 0);
            $receipt->fk_c_type_fees = (GETPOST('fk_c_type_fees', 'int') > 0 ? GETPOST('fk_c_type_fees', 'int') : 0);

            $receipt->total_ht = (float)price2num(GETPOST('total_ht', 'alpha'));
            $receipt->total_tva = (float)price2num(GETPOST('total_tva', 'alpha'));
            $receipt->total_ttc = (float)price2num(GETPOST('total_ttc', 'alpha'));

            // We delete old lines and recreate them
            $isSaved = $receipt->update($user) > 0
                && $db->query("DELETE FROM " . MAIN_DB_PREFIX . "fraispro_receipt_det WHERE fk_fraispro_receipt = " . (int)$id);

            $lines_tva = GETPOST('lines_tva', 'array');
            $lines_pu_ht = GETPOST('lines_pu_ht', 'array');
            $lines_pu_ttc = GETPOST('lines_pu_ttc', 'array');
            $lines_qty = GETPOST('lines_qty', 'array');
            $lines_ht = GETPOST('lines_ht', 'array');
            $lines_ttc = GETPOST('lines_ttc', 'array');

            foreach ($lines_tva as $k => $tva) {
                // The hidden template of the form is posted with the lines
                if (!$isSaved || (empty((float)($lines_pu_ht[$k] ?? 0)) && empty((float)($lines_pu_ttc[$k] ?? 0)))) {
                    continue;
                }

                $lineObj = new FraisproReceiptLine($db);
                $lineObj->fk_fraispro_receipt = $id;
                $lineObj->qty = (int)($lines_qty[$k] ?? 1);
                $lineObj->pu_ht = (float)($lines_pu_ht[$k] ?? 0);
                $lineObj->pu_ttc = (float)($lines_pu_ttc[$k] ?? 0);
                $lineObj->total_ht = (float)($lines_ht[$k] ?? 0);
                $lineObj->total_ttc = (float)($lines_ttc[$k] ?? 0);
                $lineObj->tva_tx = (float)$tva;
                $isSaved = $lineObj->insert() > 0;
            }
        } else {
            $receipt->error = $langs->trans('FraisproErrorReceiptAlreadySent', $receipt->ref);
        }

        if ($isSaved) {
            $db->commit();
        } else {
            $db->rollback();
        }

        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode($isSaved ? ['success' => true] : ['success' => false, 'error' => $receipt->error]);
            exit;
        }

        if (!$isSaved) {
            setEventMessages($receipt->error ?: $langs->trans('Error'), $receipt->errors, 'errors');
        } elseif (!$isSending) {
            setEventMessages("Brouillon sauvegardé.", null, 'mesgs');
        } else {
            $reportId = $receipt->sendToExpenseReport($user, GETPOSTINT('fk_expensereport'));
            if ($reportId > 0) {
                setEventMessages($langs->trans('FraisproReceiptSent', $receipt->ref, fraisproGetExpenseReportLink($reportId)), null, 'mesgs');
                header("Location: ?");
                exit;
            }
            setEventMessages($langs->trans('FraisproReceiptNotSent', $receipt->ref), $receipt->errors, 'errors');
        }
        header("Location: ?action=edit&id=" . $id);
        exit;
    }
}

if ($action == 'edit' && !empty($id)) {
    $receipt = new FraisproReceipt($db);
    if ($receipt->fetch($id) <= 0 || !$receipt->isReachable($user, 'write')) {
        accessforbidden();
    }
    if ($receipt->fk_expensereport > 0) {
        setEventMessages($langs->trans('FraisproErrorReceiptAlreadySent', $receipt->ref) . ' ' . fraisproGetExpenseReportLink((int) $receipt->fk_expensereport), null, 'warnings');
        header("Location: ?");
        exit;
    }
}

$title = 'Brouillons Frais.pro';
$help_url = '';

// Include Saturne libs
$moreJS   = [
    '/saturne/js/saturne.min.js',
    '/saturne/js/includes/hammer.min.js'
];
$moreCSS  = [
    '/saturne/css/saturne.min.css'
];

$conf->dol_hide_topmenu  = 1;
$conf->dol_hide_leftmenu = 1;

llxHeader('', $title, $help_url, '', 0, 0, $moreJS, $moreCSS, '', 'template-pwa fraispro-app');

// Include Homogeneous App Top Header
$pwaHeaderCenterHtml = '<span style="font-weight:600;">Traitement</span>';
$fraispro_header = dol_buildpath('/fraispro/view/frontend/fraispro_pwa_header.tpl.php');
if (file_exists($fraispro_header)) {
    require_once $fraispro_header;
}

if ($action == 'edit' && !empty($id)) {
    require_once __DIR__ . '/traitement_edit.php';
    // The messages are printed by the footer
    llxFooter();
    $db->close();
    exit;
}

print '<div class="pwa-container" style="padding: 10px; max-width: 1000px; margin: 0 auto;">';
// The media block of Saturne reads its token in the page, that has no other one
print '<input type="hidden" name="token" value="' . newToken() . '">';

print '<h2 style="margin-bottom: 20px;"><i class="fa fa-list"></i> Traitement des reçus</h2>';

// TODO: Query the llx_fraispro_receipt table to list the drafts for the current user
$sql = "SELECT rowid, ref, date_creation, status, description, fk_project FROM " . MAIN_DB_PREFIX . "fraispro_receipt WHERE fk_user_creat = " . ((int)$user->id) . " AND status = 1 AND (fk_expensereport IS NULL OR fk_expensereport = 0) ORDER BY ref DESC, date_creation DESC";
$resql = $db->query($sql);

if ($resql) {
    $num = $db->num_rows($resql);
    if ($num > 0) {
        print '<div class="fraispro-drafts-list" style="display: flex; flex-direction: column; gap: 10px;">';
        
        require_once DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php';
        
        while ($obj = $db->fetch_object($resql)) {
            $ref = $obj->ref ? $obj->ref : (string)$obj->rowid; // Fallback to rowid if ref is empty
            $dir = $conf->fraispro->dir_output . '/' . dol_sanitizeFileName($ref);
            $thumbUrl = '';
            $urlsJson = '[]';
            
            if (dol_is_dir($dir)) {
                $urls = fraisproGetReceiptPhotoUrls(dol_sanitizeFileName($ref));
                if (!empty($urls)) {
                    $thumbUrl = $urls[0];
                    $urlsJson = json_encode($urls);
                }
            }
            
            print '<div class="draft-card" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 15px; display: flex; align-items: center; justify-content: space-between;">';
            // Left: Image
            $sanitizedRef = dol_escape_htmltag(dol_sanitizeFileName($ref));
            print '  <div id="gallery-' . $sanitizedRef . '" class="draft-left linked-medias" style="display: flex; align-items: center; gap: 15px;">';
            print '    <div class="fast-upload-options" data-from-type="fraispro" data-from-subdir="' . $sanitizedRef . '"></div>';
            print '    <div class="saturne-media-gallery">';
            
            // Thumbnail
            if ($thumbUrl) {
                print '      <img src="' . $thumbUrl . '&v=' . time() . '" class="open-media-editor-as-gallery" data-json="' . htmlspecialchars($urlsJson, ENT_QUOTES, 'UTF-8') . '" style="cursor: pointer; width: 60px; height: 60px; object-fit: cover; border-radius: 8px;" alt="Reçu">';
            } else {
                print '      <div style="width: 60px; height: 60px; background: #e2e8f0; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #94a3b8;">';
                print '        <i class="fas fa-image"></i>';
                print '      </div>';
            }
            print '    </div>';
            
            $displayRef = empty($obj->ref) ? '(PROV' . $obj->rowid . ')' : $obj->ref;
            print '    <div class="draft-info">';
            print '      <strong style="color: #1e293b; display: block; font-size: 15px;">' . $displayRef . '</strong>';
            if (!empty($obj->description)) {
                print '      <span style="color: #334155; display: block; font-size: 13px; margin: 2px 0;">' . dol_htmlentities($obj->description) . '</span>';
            }
            print '      <span style="color: #64748b; font-size: 12px;">' . dol_print_date($db->jdate($obj->date_creation), 'dayhour', 'tzuser') . '</span>';
            print '    </div>';
            print '  </div>'; // end draft-left
            
            print '  <div class="draft-actions">';
            // Add a simple circular button to view/edit (icon only)
            if ($permissiontoadd) {
                print '    <a href="?action=edit&id=' . $obj->rowid . '" class="button" style="padding: 0 !important; width: 36px !important; height: 36px !important; min-width: 36px !important; border-radius: 50% !important; display: inline-flex; align-items: center; justify-content: center; font-size: 14px; margin: 0;"><i class="fa fa-pen"></i></a>';
            }
            if ($permissiontodelete) {
                print '    <a href="?action=delete&id=' . $obj->rowid . '&token=' . newToken() . '" class="button" style="padding: 0 !important; width: 36px !important; height: 36px !important; min-width: 36px !important; border-radius: 50% !important; display: inline-flex; align-items: center; justify-content: center; font-size: 14px; margin: 0 0 0 5px; background: #ef4444; border-color: #ef4444; color: white;"><i class="fa fa-trash"></i></a>';
            }
            print '  </div>';
            print '</div>';
        }
        print '</div>';
    } else {
        print '<div style="text-align: center; padding: 40px 20px; color: #94a3b8; background: #f8fafc; border-radius: 8px; border: 1px dashed #cbd5e1;">';
        print '  <i class="fa fa-inbox" style="font-size: 40px; margin-bottom: 15px; color: #cbd5e1;"></i><br>';
        print '  Aucun reçu en attente d\'affectation.';
        print '</div>';
    }
    $db->free($resql);
} else {
    dol_print_error($db);
}

print '</div>'; // end pwa-container

// Include Homogeneous App Bottom Nav
$fraispro_bottom_nav = dol_buildpath('/fraispro/view/frontend/fraispro_pwa_bottom_nav.tpl.php');
if (file_exists($fraispro_bottom_nav)) {
    require_once $fraispro_bottom_nav;
}

llxFooter();
$db->close();
