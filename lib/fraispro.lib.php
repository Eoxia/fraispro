<?php
/* Copyright (C) ---Replace with your own copyright and developer email---
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    htdocs/modulebuilder/template/lib/fraispro.lib.php
 * \ingroup fraispro
 * \brief   Library files with common functions for Fraispro
 */

/**
 * Prepare admin pages header
 *
 * @return array<array{string,string,string}>
 */
function fraisproAdminPrepareHead()
{
	global $langs, $conf;

	// global $db;
	// $extrafields = new ExtraFields($db);
	// $extrafields->fetch_name_optionals_label('myobject');

	$langs->load("fraispro@fraispro");

	$h = 0;
	$head = array();

	$head[$h][0] = dol_buildpath("/fraispro/admin/setup.php", 1);
	$head[$h][1] = $langs->trans("Settings");
	$head[$h][2] = 'settings';
	$h++;

	/*
	$head[$h][0] = dol_buildpath("/fraispro/admin/fraispro_extrafields.php", 1);
	$head[$h][1] = $langs->trans("ExtraFields");
	$nbExtrafields = (isset($extrafields->attributes['myobject']['label']) && is_countable($extrafields->attributes['myobject']['label'])) ? count($extrafields->attributes['myobject']['label']) : 0;
	if ($nbExtrafields > 0) {
		$head[$h][1] .= '<span class="badge marginleftonlyshort">' . $nbExtrafields . '</span>';
	}
	$head[$h][2] = 'myobject_extrafields';
	$h++;

	$head[$h][0] = dol_buildpath("/fraispro/admin/fraisprodet_extrafields.php", 1);
	$head[$h][1] = $langs->trans("ExtraFieldsLines");
	$nbExtrafields = (isset($extrafields->attributes['myobjectline']['label']) && is_countable($extrafields->attributes['myobjectline']['label'])) ? count($extrafields->attributes['myobject']['label']) : 0;
	if ($nbExtrafields > 0) {
		$head[$h][1] .= '<span class="badge marginleftonlyshort">' . $nbExtrafields . '</span>';
	}
	$head[$h][2] = 'myobject_extrafieldsline';
	$h++;
	*/

	$head[$h][0] = dol_buildpath("/fraispro/admin/about.php", 1);
	$head[$h][1] = $langs->trans("About");
	$head[$h][2] = 'about';
	$h++;

	// Show more tabs from modules
	// Entries must be declared in modules descriptor with line
	//$this->tabs = array(
	//	'entity:+tabname:Title:@fraispro:/fraispro/mypage.php?id=__ID__'
	//); // to add new tab
	//$this->tabs = array(
	//	'entity:-tabname:Title:@fraispro:/fraispro/mypage.php?id=__ID__'
	//); // to remove a tab
	complete_head_from_modules($conf, $langs, null, $head, $h, 'fraispro@fraispro');

	complete_head_from_modules($conf, $langs, null, $head, $h, 'fraispro@fraispro', 'remove');

	return $head;
}

/**
 * Authors whose records the user reaches: themself and the users below them in the hierarchy
 *
 * @param	User	$user		User asking
 * @param	string	$element	'receipt' or 'expensereport', each one has its own right to reach everybody
 * @return	int[]|null			Ids of the authors, null when the user reaches everybody
 */
function fraisproGetReachableAuthors(User $user, string $element)
{
	if ($element == 'expensereport') {
		$reachesEverybody = $user->hasRight('expensereport', 'readall') || $user->hasRight('expensereport', 'lire_tous');
	} else {
		$reachesEverybody = $user->hasRight('fraispro', 'receipt', 'readall');
	}

	return $reachesEverybody ? null : array_map('intval', $user->getAllChildIds(1));
}

/**
 * Tell if the user reaches the records of an author
 *
 * @param	User	$user		User asking
 * @param	int		$authorId	Id of the author of the record
 * @param	string	$element	'receipt' or 'expensereport'
 * @return	bool				True if the user reaches them
 */
function fraisproIsAuthorReachable(User $user, int $authorId, string $element): bool
{
	$authors = fraisproGetReachableAuthors($user, $element);

	return $authors === null || in_array($authorId, $authors, true);
}

/**
 * SQL condition keeping the records of the authors the user reaches
 *
 * @param	User	$user		User asking
 * @param	string	$field		Column of the author, with the alias of its table
 * @param	string	$element	'receipt' or 'expensereport'
 * @return	string				Condition starting with AND, empty when the user reaches everybody
 */
function fraisproGetAuthorSqlFilter(User $user, string $field, string $element): string
{
	global $db;

	$authors = fraisproGetReachableAuthors($user, $element);

	return $authors === null ? '' : " AND ".$field." IN (".$db->sanitize(implode(',', $authors)).")";
}

/**
 * Tell if the user reaches the folder holding the photos and the voice messages of a receipt
 *
 * The folder has the name of the receipt. The photos just taken wait in a folder of their author.
 *
 * @param	User	$user		User asking
 * @param	string	$folder		Folder, relative to the documents of the module
 * @param	string	$right		'read' or 'write'
 * @return	bool				True if the user reaches it
 */
function fraisproIsReceiptFolderReachable(User $user, string $folder, string $right): bool
{
	global $db;

	if (!$user->hasRight('fraispro', 'receipt', $right)) {
		return false;
	}
	if ($folder === 'tmp/fast_capture_'.$user->id) {
		return true;
	}
	if ($folder === '' || dol_sanitizeFileName($folder) !== $folder) {
		return false;
	}

	// A character forbidden in a file name is a _ in the folder, that LIKE takes for any character
	$sql = "SELECT ref, fk_user_creat FROM ".$db->prefix()."fraispro_receipt WHERE ref LIKE '".$db->escape($folder)."'";
	$resql = $db->query($sql);
	$isReachable = false;
	while ($resql && ($obj = $db->fetch_object($resql))) {
		if (dol_sanitizeFileName($obj->ref) !== $folder) {
			continue;
		}
		if (!fraisproIsAuthorReachable($user, (int) $obj->fk_user_creat, 'receipt')) {
			return false;
		}
		$isReachable = true;
	}

	return $isReachable;
}

/**
 * Stop the request when the media block of Saturne aims at something else than a receipt the user may change
 *
 * The module and the folder come from the browser.
 *
 * @param	User	$user	User asking
 * @return	string			Folder of the receipt, relative to the documents of the module
 */
function fraisproCheckMediaBlockFolder(User $user): string
{
	$module = GETPOST('module_name', 'alpha');
	$folder = GETPOST('sub_dir', 'alphanohtml');
	if ($folder === '') {
		$folder = GETPOST('subdir', 'alphanohtml');
	}

	if (($module !== '' && dol_strtolower($module) !== 'fraispro') || !fraisproIsReceiptFolderReachable($user, $folder, 'write')) {
		http_response_code(403);
		exit;
	}

	return $folder;
}

/**
 * Store the photos and PDF sent by the media block of Saturne into the folder of a receipt
 *
 * @param	string	$folder		Folder of the receipt, checked by fraisproCheckMediaBlockFolder()
 * @return	bool				True if the files are stored
 */
function fraisproStoreReceiptFiles(string $folder): bool
{
	global $conf;

	require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
	require_once DOL_DOCUMENT_ROOT.'/core/lib/images.lib.php';

	$names = isset($_FILES['userfile']) ? (array) $_FILES['userfile']['name'] : array();
	$tmpNames = isset($_FILES['userfile']) ? (array) $_FILES['userfile']['tmp_name'] : array();
	if (empty($names)) {
		return false;
	}

	// The type is read in the content of the file, the name comes from the browser. A SVG is image/svg up to PHP 7.4, image/svg+xml after
	$finfo = new finfo(FILEINFO_MIME_TYPE);
	foreach ($names as $key => $name) {
		$mimeType = empty($tmpNames[$key]) ? '' : (string) $finfo->file($tmpNames[$key]);
		$isImage = strpos($mimeType, 'image/') === 0 && strpos($mimeType, 'image/svg') !== 0 && image_format_supported($name) >= 0;
		$isPdf = $mimeType === 'application/pdf' && preg_match('/\.pdf$/i', $name);
		if (!$isImage && !$isPdf) {
			return false;
		}
	}

	$uploadDir = $conf->fraispro->dir_output.'/'.$folder;
	if (!dol_is_dir($uploadDir)) {
		dol_mkdir($uploadDir);
	}

	$allowOverwrite = GETPOSTISSET('overwrite') ? GETPOSTINT('overwrite') : 1;
	$result = dol_add_file_process($uploadDir, $allowOverwrite, 1, 'userfile', '', null, '', 1);

	// The application has its own messages, dol_add_file_process() adds one per file
	if (isset($_SESSION['dol_events']['mesgs'])) {
		$_SESSION['dol_events']['mesgs'] = array();
	}

	return $result > 0;
}

/**
 * URL of the photos of a receipt, the latest first
 *
 * @param	string	$folder		Folder of the receipt, relative to the documents of the module
 * @return	string[]			URL served by document.php, that checks the access to the receipt
 */
function fraisproGetReceiptPhotoUrls(string $folder): array
{
	global $conf;

	require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';

	$urls = array();
	foreach (dol_dir_list($conf->fraispro->dir_output.'/'.$folder, 'files', 0, '\.(png|jpg|jpeg|gif|webp)$', '', 'date', SORT_DESC) as $photo) {
		$urls[] = DOL_URL_ROOT.'/document.php?modulepart=fraispro&entity='.((int) $conf->entity).'&file='.urlencode($folder.'/'.$photo['name']);
	}

	return $urls;
}

/**
 * Tell if the user may bill the expenses on a customer invoice
 *
 * @param	User	$user			User asking
 * @param	int		$invoiceId		Id of the invoice
 * @param	string	$right			'lire' or 'creer'
 * @return	bool					True if the user reaches this invoice with this right
 */
function fraisproIsInvoiceReachable(User $user, int $invoiceId, string $right): bool
{
	return $invoiceId > 0 && isModEnabled('invoice') && $user->hasRight('facture', $right)
		&& restrictedArea($user, 'facture', $invoiceId, '', '', 'fk_soc', 'rowid', 0, 1) > 0;
}

/**
 * SQL condition keeping the customer invoices the user reaches: those of their company for an external user, those of
 * their customers for a sales representative
 *
 * @param	User	$user	User asking
 * @return	string			Condition starting with AND on the alias f of llx_facture, empty when there is no limit
 */
function fraisproGetInvoiceSqlFilter(User $user): string
{
	global $db;

	if ($user->socid > 0) {
		return " AND f.fk_soc = ".((int) $user->socid);
	}
	if (!$user->hasRight('societe', 'client', 'voir')) {
		return " AND EXISTS (SELECT sc.rowid FROM ".$db->prefix()."societe_commerciaux as sc WHERE sc.fk_soc = f.fk_soc AND sc.fk_user = ".((int) $user->id).")";
	}

	return '';
}

/**
 * Tell if the user may add lines to the expense reports of an author. Same rule as the card of an expense report: for
 * oneself and the users below, or for everybody with the advanced right
 *
 * @param	User	$user		User asking
 * @param	int		$authorId	Id of the user the expense reports are for
 * @return	bool				True if the user may
 */
function fraisproCanFillExpenseReportOf(User $user, int $authorId): bool
{
	if (!isModEnabled('expensereport')) {
		return false;
	}
	if (getDolGlobalString('MAIN_USE_ADVANCED_PERMS') && $user->hasRight('expensereport', 'writeall_advance')) {
		return true;
	}

	return $user->hasRight('expensereport', 'creer') && in_array($authorId, array_map('intval', $user->getAllChildIds(1)), true);
}

/**
 * Get the link to an expense report, with its reference
 *
 * @param	int		$reportId	Id of the expense report
 * @return	string				HTML link, empty when the expense report does not exist
 */
function fraisproGetExpenseReportLink(int $reportId): string
{
	global $db;

	require_once DOL_DOCUMENT_ROOT.'/expensereport/class/expensereport.class.php';
	$report = new ExpenseReport($db);

	return $report->fetch($reportId) > 0 ? $report->getNomUrl(1, '', 0, 0, '', 1) : '';
}

/**
 * Tell if the user reaches the expense report of a line
 *
 * @param	User	$user		User asking
 * @param	int		$lineId		Id of the line (llx_expensereport_det)
 * @return	bool				True if the user reaches it
 */
function fraisproIsExpenseLineReachable(User $user, int $lineId): bool
{
	global $db;

	$sql = "SELECT er.fk_user_author FROM ".$db->prefix()."expensereport_det as d";
	$sql .= " INNER JOIN ".$db->prefix()."expensereport as er ON er.rowid = d.fk_expensereport";
	$sql .= " WHERE d.rowid = ".((int) $lineId)." AND er.entity IN (".getEntity('expensereport').")";
	$resql = $db->query($sql);
	$obj = $resql ? $db->fetch_object($resql) : null;

	return is_object($obj) && $user->hasRight('expensereport', 'lire') && fraisproIsAuthorReachable($user, (int) $obj->fk_user_author, 'expensereport');
}
