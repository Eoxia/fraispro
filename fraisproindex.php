<?php
/* Copyright (C) 2001-2005  Rodolphe Quiedeville    <rodolphe@quiedeville.org>
 * Copyright (C) 2004-2015  Laurent Destailleur     <eldy@users.sourceforge.net>
 * Copyright (C) 2005-2012  Regis Houssin           <regis.houssin@inodbox.com>
 * Copyright (C) 2015       Jean-FranÃ§ois Ferry     <jfefe@aternatik.fr>
 * Copyright (C) 2024       FrÃ©dÃ©ric France         <frederic.france@free.fr>
 * Copyright (C) ---Replace with your own copyright and developer email---
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 *	\file       htdocs/modulebuilder/template/fraisproindex.php
 *	\ingroup    fraispro
 *	\brief      Home page of fraispro top menu
 */

// Load Dolibarr environment
$res = 0;
// Try main.inc.php into web root known defined into CONTEXT_DOCUMENT_ROOT (not always defined)
if (!$res && !empty($_SERVER["CONTEXT_DOCUMENT_ROOT"])) {
	$res = @include $_SERVER["CONTEXT_DOCUMENT_ROOT"]."/main.inc.php";
}
// Try main.inc.php into web root detected using web root calculated from SCRIPT_FILENAME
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
if (!$res && $i > 0 && file_exists(dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php")) {
	$res = @include dirname(substr($tmp, 0, ($i + 1)))."/main.inc.php";
}
// Try main.inc.php using relative path
if (!$res && file_exists("../main.inc.php")) {
	$res = @include "../main.inc.php";
}
if (!$res && file_exists("../../main.inc.php")) {
	$res = @include "../../main.inc.php";
}
if (!$res && file_exists("../../../main.inc.php")) {
	$res = @include "../../../main.inc.php";
}
if (!$res) {
	die("Include of main fails");
}

require_once DOL_DOCUMENT_ROOT.'/expensereport/class/expensereport.class.php';
dol_include_once('/fraispro/class/fraispro_receipt.class.php');
dol_include_once('/fraispro/lib/fraispro.lib.php');

/**
 * @var Conf $conf
 * @var DoliDB $db
 * @var Translate $langs
 * @var User $user
 */

// Load translation files required by the page
$langs->loadLangs(array("fraispro@fraispro", "trips", "bills"));

$max = getDolGlobalInt('MAIN_SIZE_SHORTLIST_LIMIT', 5);

// Security check
$canReadReceipts = $user->hasRight('fraispro', 'receipt', 'read');
$canReadReports = isModEnabled('expensereport') && $user->hasRight('expensereport', 'lire');
if (!isModEnabled('fraispro') || (!$canReadReceipts && !$canReadReports)) {
	accessforbidden();
}


/*
 * View
 */

llxHeader("", $langs->trans("FraisproArea"), '', '', 0, 0, '', '', '', 'mod-fraispro page-index');

$appButton = '';
if ($canReadReceipts) {
	$appButton = dolGetButtonTitle($langs->trans('FraisproOpenApp'), '', 'fa fa-mobile', dol_buildpath('/fraispro/view/frontend/app.php', 1));
}

print load_fiche_titre($langs->trans("FraisproArea"), $appButton, 'fraispro.png@fraispro');

print '<div class="fichecenter"><div class="fichehalfleft">';

// Receipts that are not in an expense report yet
if ($canReadReceipts) {
	$sqlWhere = " FROM ".$db->prefix()."fraispro_receipt as r";
	$sqlWhere .= " LEFT JOIN ".$db->prefix()."user as u ON u.rowid = r.fk_user_creat";
	$sqlWhere .= " WHERE r.status IN (".FraisproReceipt::STATUS_DRAFT.", ".FraisproReceipt::STATUS_VALIDATED.")";
	$sqlWhere .= " AND (r.fk_expensereport IS NULL OR r.fk_expensereport = 0)";
	$sqlWhere .= fraisproGetAuthorSqlFilter($user, 'r.fk_user_creat', 'receipt');

	$resql = $db->query("SELECT COUNT(r.rowid) as nb".$sqlWhere);
	if (!$resql) {
		dol_print_error($db);
	}
	$obj = $resql ? $db->fetch_object($resql) : null;
	$nbPending = $obj ? (int) $obj->nb : 0;

	print '<div class="div-table-responsive-no-min"><table class="noborder centpercent">';
	print '<tr class="liste_titre"><th colspan="3">'.$langs->trans("FraisproPendingReceipts");
	print '<a href="'.dol_buildpath('/fraispro/fraisproreceipt_list.php', 1).'"><span class="badge marginleftonlyshort">'.$nbPending.'</span></a></th>';
	print '<th class="right">'.$langs->trans("AmountTTC").'</th></tr>';

	$sql = "SELECT r.rowid, r.ref, r.description, r.status, r.date_receipt, r.date_creation, r.total_ttc, u.rowid as userid, u.lastname, u.firstname, u.login, u.photo, u.statut as userstatus";
	$sql .= $sqlWhere;
	$sql .= $db->order('r.date_creation,r.rowid', 'DESC,DESC');
	$sql .= $db->plimit($max);
	$resql = $db->query($sql);
	if (!$resql) {
		dol_print_error($db);
	}
	while ($resql && ($obj = $db->fetch_object($resql))) {
		$receipt = new FraisproReceipt($db);
		$receipt->id = (int) $obj->rowid;
		$receipt->ref = (string) $obj->ref;
		$receipt->status = (int) $obj->status;

		$author = new User($db);
		$author->id = (int) $obj->userid;
		$author->lastname = (string) $obj->lastname;
		$author->firstname = (string) $obj->firstname;
		$author->login = (string) $obj->login;
		$author->photo = (string) $obj->photo;
		$author->status = (int) $obj->userstatus;

		print '<tr class="oddeven">';
		print '<td class="nowraponall">'.$receipt->getNomUrl(1);
		if ($obj->description) {
			print '<br><span class="opacitymedium small">'.dol_escape_htmltag(dol_trunc((string) $obj->description, 40)).'</span>';
		}
		print '</td>';
		print '<td class="tdoverflowmax150">'.($author->id > 0 ? $author->getNomUrl(-1) : '').'</td>';
		print '<td class="center nowraponall">'.dol_print_date($db->jdate($obj->date_receipt ? $obj->date_receipt : $obj->date_creation), 'day').'</td>';
		print '<td class="right nowraponall">'.($obj->total_ttc > 0 ? price($obj->total_ttc) : '').'</td>';
		print '</tr>';
	}
	if ($nbPending == 0) {
		print '<tr class="oddeven"><td colspan="4"><span class="opacitymedium">'.$langs->trans("FraisproNoPendingReceipt").'</span></td></tr>';
	}
	print '</table></div><br>';
}

print '</div><div class="fichehalfright">';

// Latest modified expense reports
if ($canReadReports) {
	print '<div class="div-table-responsive-no-min"><table class="noborder centpercent">';
	print '<tr class="liste_titre"><th colspan="3">'.$langs->trans("FraisproLatestExpenseReports");
	print '<a href="'.dol_buildpath('/fraispro/fraispro_list.php', 1).'"><span class="badge marginleftonlyshort">...</span></a></th>';
	print '<th class="right">'.$langs->trans("AmountTTC").'</th><th></th></tr>';

	$sql = "SELECT er.rowid, er.ref, er.date_debut, er.total_ttc, er.fk_statut as status, u.rowid as userid, u.lastname, u.firstname, u.login, u.photo, u.statut as userstatus";
	$sql .= " FROM ".$db->prefix()."expensereport as er";
	$sql .= " LEFT JOIN ".$db->prefix()."user as u ON u.rowid = er.fk_user_author";
	$sql .= " WHERE er.entity IN (".getEntity('expensereport').")";
	$sql .= fraisproGetAuthorSqlFilter($user, 'er.fk_user_author', 'expensereport');
	$sql .= $db->order('er.tms,er.rowid', 'DESC,DESC');
	$sql .= $db->plimit($max);
	$resql = $db->query($sql);
	if (!$resql) {
		dol_print_error($db);
	}
	$nbReports = 0;
	while ($resql && ($obj = $db->fetch_object($resql))) {
		$nbReports++;
		$report = new ExpenseReport($db);
		$report->id = (int) $obj->rowid;
		$report->ref = (string) $obj->ref;
		$report->status = (int) $obj->status;
		$report->fk_statut = (int) $obj->status;

		$author = new User($db);
		$author->id = (int) $obj->userid;
		$author->lastname = (string) $obj->lastname;
		$author->firstname = (string) $obj->firstname;
		$author->login = (string) $obj->login;
		$author->photo = (string) $obj->photo;
		$author->status = (int) $obj->userstatus;

		print '<tr class="oddeven">';
		print '<td class="nowraponall">'.$report->getNomUrl(1).'</td>';
		print '<td class="tdoverflowmax100">'.($author->id > 0 ? $author->getNomUrl(-1) : '').'</td>';
		print '<td class="center nowraponall">'.dol_print_date($db->jdate($obj->date_debut), '%b %Y').'</td>';
		print '<td class="right nowraponall">'.price($obj->total_ttc).'</td>';
		print '<td class="right">'.$report->getLibStatut(3).'</td>';
		print '</tr>';
	}
	if ($nbReports == 0) {
		print '<tr class="oddeven"><td colspan="5"><span class="opacitymedium">'.$langs->trans("None").'</span></td></tr>';
	}
	print '</table></div><br>';
}

print '</div></div>';

// End of page
llxFooter();
$db->close();
