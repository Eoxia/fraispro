<?php
/* Copyright (C) 2017       Laurent Destailleur      <eldy@users.sourceforge.net>
 * Copyright (C) 2023-2024  FrÃ©dÃ©ric France          <frederic.france@free.fr>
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
 * \file        htdocs/modulebuilder/template/class/fraispro.class.php
 * \ingroup     fraispro
 * \brief       This file is a CRUD class file for Fraispro (Create/Read/Update/Delete)
 */

// Put here all includes required by your class file
require_once DOL_DOCUMENT_ROOT.'/core/class/commonobject.class.php';
dol_include_once('/fraispro/lib/fraispro.lib.php');
//require_once DOL_DOCUMENT_ROOT . '/societe/class/societe.class.php';
//require_once DOL_DOCUMENT_ROOT . '/product/class/product.class.php';

/**
 * Class for Fraispro
 */
class FraisproReceipt extends CommonObject
{
	/**
	 * @var string 		ID of module.
	 */
	public $module = 'fraispro';

	/**
	 * @var string 		ID to identify managed object.
	 */
	public $element = 'fraispro_receipt';

	/**
	 * @var string 		Name of table without prefix where object is stored. This is also the key used for extrafields management (so extrafields know the link to the parent table).
	 */
	public $table_element = 'fraispro_receipt';

	/**
	 * @var string 		If permission must be checkec with hasRight('fraispro', 'read') and not hasright('mymodyle', 'Fraispro', 'read'), you can uncomment this line
	 */
	//public $element_for_permission = 'fraispro';

	/**
	 * @var string 		String with name of icon for Fraispro. Must be a 'fa-xxx' fontawesome code (or 'fa-xxx_fa_color_size') or 'fraispro@fraispro' if picto is file 'img/object_myobject.png'.
	 */
	public $picto = 'fa-file';

	/**
	 * @var int<0,1>	Does object support extrafields ? 0=No, 1=Yes
	 */
	public $isextrafieldmanaged = 0;

	/**
	 * @var int<0,1>|string|null  	Does this object support multicompany module ?
	 * 								0=No test on entity, 1=Test with field entity in local table, 'field@table'=Test entity into the field@table (example 'fk_soc@societe')
	 */
	public $ismultientitymanaged = 0;


	const STATUS_DRAFT = 0;
	const STATUS_VALIDATED = 1;
	const STATUS_CANCELED = 9;

	/**
	 * VAT rates proposed on the lines of a receipt
	 */
	const VAT_RATES = array(20, 10, 5.5, 2.1, 0);

	/**
	 *  'type' field format:
	 *  	'integer', 'integer:ObjectClass:PathToClass[:AddCreateButtonOrNot[:Filter[:Sortfield]]]',
	 *  	'select' (list of values are in 'options'. for integer list of values are in 'arrayofkeyval'),
	 *  	'sellist:TableName:LabelFieldName[:KeyFieldName[:KeyFieldParent[:Filter[:CategoryIdType[:CategoryIdList[:SortField]]]]]]',
	 *  	'chkbxlst:...',
	 *  	'varchar(x)',
	 *  	'text', 'text:none', 'html',
	 *   	'double(24,8)', 'real', 'price', 'stock',
	 *  	'date', 'datetime', 'timestamp', 'duration',
	 *  	'boolean', 'checkbox', 'radio', 'array',
	 *  	'email', 'phone', 'url', 'password', 'ip'
	 *		Note: Filter must be a Dolibarr Universal Filter syntax string. Example: "(t.ref:like:'SO-%') or (t.date_creation:<:'20160101') or (t.status:!=:0) or (t.nature:is:NULL)"
	 *  'length' the length of field. Example: 255, '24,8'
	 *  'label' the translation key.
	 *  'langfile' the key of the language file for translation.
	 *  'alias' the alias used into some old hard coded SQL requests
	 *  'picto' is code of a picto to show before value in forms
	 *  'enabled' is a condition when the field must be managed (Example: 1 or 'getDolGlobalInt("MY_SETUP_PARAM")' or 'isModEnabled("multicurrency")' ...)
	 *  'position' is the sort order of field.
	 *  'notnull' is set to 1 if not null in database. Set to -1 if we must set data to null if empty ('' or 0).
	 *  'visible' says if field is visible in list (Examples: 0=Not visible, 1=Visible on list and create/update/view forms, 2=Visible on list only, 3=Visible on create/update/view form only (not list), 4=Visible on list and update/view form (not create). 5=Visible on list and view form (not create/not update). 6=visible on list and update/view form (not update). Using a negative value means field is not shown by default on list but can be selected for viewing)
	 *  'noteditable' says if field is not editable (1 or 0)
	 *  'alwayseditable' says if field can be modified also when status is not draft ('1' or '0')
	 *  'default' is a default value for creation (can still be overwrote by the Setup of Default Values if field is editable in creation form). Note: If default is set to '(PROV)' and field is 'ref', the default value will be set to '(PROVid)' where id is rowid when a new record is created.
	 *  'index' if we want an index in database.
	 *  'foreignkey'=>'tablename.field' if the field is a foreign key (it is recommended to name the field fk_...).
	 *  'searchall' is 1 if we want to search in this field when making a search from the quick search button.
	 *  'isameasure' must be set to 1 or 2 if field can be used for measure. Field type must be summable like integer or double(24,8). Use 1 in most cases, or 2 if you don't want to see the column total into list (for example for percentage)
	 *  'css' and 'cssview' and 'csslist' is the CSS style to use on field. 'css' is used in creation and update. 'cssview' is used in view mode. 'csslist' is used for columns in lists. For example: 'css'=>'minwidth300 maxwidth500 widthcentpercentminusx', 'cssview'=>'wordbreak', 'csslist'=>'tdoverflowmax200'
	 *  'placeholder' to set the placeholder of a varchar field.
	 *  'help' and 'helplist' is a 'TranslationString' to use to show a tooltip on field. You can also use 'TranslationString:keyfortooltiponlick' for a tooltip on click.
	 *  'showoncombobox' if value of the field must be visible into the label of the combobox that list record
	 *  'disabled' is 1 if we want to have the field locked by a 'disabled' attribute. In most cases, this is never set into the definition of $fields into class, but is set dynamically by some part of code like the constructor of the class.
	 *  'arrayofkeyval' to set a list of values if type is a list of predefined values. For example: array("0"=>"Draft","1"=>"Active","-1"=>"Cancel"). Note that type can be 'integer' or 'varchar'
	 *  'autofocusoncreate' to have field having the focus on a create form. Only 1 field should have this property set to 1.
	 *  'comment' is not used. You can store here any text of your choice. It is not used by application.
	 *	'validate' is 1 if you need to validate the field with $this->validateField(). Need MAIN_ACTIVATE_VALIDATION_RESULT.
	 *  'copytoclipboard' is 1 or 2 to allow to add a picto to copy value into clipboard (1=picto after label, 2=picto after value)
	 *
	 *  Note: To have value dynamic, you can set value to 0 in definition and edit the value on the fly into the constructor.
	 */

	// BEGIN MODULEBUILDER PROPERTIES
	/**
	 * @inheritdoc
	 * Array with all fields and their property. Do not use it as a static var. It may be modified by constructor.
	 */
	public $fields = array(
		'rowid' => array('type' => 'integer', 'label' => 'TechnicalID', 'enabled' => 1, 'position' => 1, 'notnull' => 1, 'visible' => 0, 'noteditable' => 1, 'index' => 1, 'css' => 'left', 'comment' => 'Id', 'lang' => 'fraispro@fraispro'),
		'ref' => array('type' => 'varchar(128)', 'label' => 'Ref', 'enabled' => 1, 'position' => 10, 'notnull' => 1, 'visible' => 1, 'index' => 1, 'searchall' => 1, 'showoncombobox' => 1, 'validate' => 1, 'default' => '(PROV)', 'comment' => 'Reference', 'lang' => 'fraispro@fraispro'),
		'fk_expensereport' => array('type' => 'integer:ExpenseReport:expensereport/class/expensereport.class.php', 'label' => 'ExpenseReport', 'enabled' => 1, 'position' => 20, 'notnull' => -1, 'visible' => 5, 'index' => 1, 'lang' => 'fraispro@fraispro'),
		'fk_facture_fourn' => array('type' => 'integer:FactureFournisseur:fourn/class/fournisseur.facture.class.php', 'label' => 'SupplierInvoice', 'enabled' => 1, 'position' => 21, 'notnull' => -1, 'visible' => 1, 'index' => 1, 'lang' => 'fraispro@fraispro'),
		'date_receipt' => array('type' => 'date', 'label' => 'Date', 'enabled' => 1, 'position' => 25, 'notnull' => -1, 'visible' => 1, 'lang' => 'fraispro@fraispro'),
		'total_ht' => array('type' => 'double(24,8)', 'label' => 'TotalHT', 'enabled' => 1, 'position' => 26, 'notnull' => 1, 'default' => 0, 'visible' => 1, 'lang' => 'fraispro@fraispro'),
		'total_tva' => array('type' => 'double(24,8)', 'label' => 'TotalTVA', 'enabled' => 1, 'position' => 27, 'notnull' => 1, 'default' => 0, 'visible' => 1, 'lang' => 'fraispro@fraispro'),
		'total_ttc' => array('type' => 'double(24,8)', 'label' => 'TotalTTC', 'enabled' => 1, 'position' => 28, 'notnull' => 1, 'default' => 0, 'visible' => 1, 'lang' => 'fraispro@fraispro'),
		'sha' => array('type' => 'varchar(255)', 'label' => 'SHA', 'enabled' => 1, 'position' => 30, 'notnull' => -1, 'visible' => 0, 'lang' => 'fraispro@fraispro'),
		'date_creation' => array('type' => 'datetime', 'label' => 'DateCreation', 'enabled' => 1, 'position' => 500, 'notnull' => 1, 'visible' => -2, 'lang' => 'fraispro@fraispro'),
		'tms' => array('type' => 'timestamp', 'label' => 'DateModification', 'enabled' => 1, 'position' => 501, 'notnull' => 0, 'visible' => -2, 'lang' => 'fraispro@fraispro'),
		'fk_user_creat' => array('type' => 'integer:User:user/class/user.class.php', 'label' => 'UserAuthor', 'picto' => 'user', 'enabled' => 1, 'position' => 510, 'notnull' => 1, 'visible' => -2, 'foreignkey' => '0', 'csslist' => 'tdoverflowmax150', 'lang' => 'fraispro@fraispro'),
		'fk_user_modif' => array('type' => 'integer:User:user/class/user.class.php', 'label' => 'UserModif', 'picto' => 'user', 'enabled' => 1, 'position' => 511, 'notnull' => -1, 'visible' => -2, 'csslist' => 'tdoverflowmax150', 'lang' => 'fraispro@fraispro'),
		'status' => array('type' => 'integer', 'label' => 'Status', 'enabled' => 1, 'position' => 2000, 'notnull' => 1, 'visible' => 1, 'index' => 1, 'arrayofkeyval' => array(0 => 'Draft', '1' => 'Validated', 9 => 'Canceled'), 'validate' => 1, 'lang' => 'fraispro@fraispro'),
		'description' => array('type' => 'text', 'label' => 'Description', 'enabled' => 1, 'position' => 40, 'notnull' => -1, 'visible' => 1, 'lang' => 'fraispro@fraispro'),
		'fk_project' => array('type' => 'integer:Project:projet/class/project.class.php', 'label' => 'Project', 'enabled' => 1, 'position' => 50, 'notnull' => -1, 'visible' => 1, 'lang' => 'fraispro@fraispro'),
		'fk_c_type_fees' => array('type' => 'integer', 'label' => 'Type', 'enabled' => 1, 'position' => 55, 'notnull' => -1, 'visible' => 1),
	);

	/**
	 * @var int ID
	 */
	public $rowid;

	/**
	 * @var int fk_facture_fourn
	 */
	public $fk_facture_fourn;
	
	/**
	 * @var int|string date_receipt
	 */
	public $date_receipt;
	
	/**
	 * @var float total_ht
	 */
	public $total_ht;
	
	/**
	 * @var float total_tva
	 */
	public $total_tva;
	
	/**
	 * @var float total_ttc
	 */
	public $total_ttc;
	
	/**
	 * @var string Description
	 */
	public $description;
	
	/**
	 * @var int fk_project
	 */
	public $fk_project;

	/**
	 * @var int fk_c_type_fees
	 */
	public $fk_c_type_fees;

	/**
	 * @var string Ref
	 */
	public $ref;

	/**
	 * @var int Entity
	 */
	public $entity;

	/**
	 * @var int fk_expensereport
	 */
	public $fk_expensereport;

	/**
	 * @var string sha
	 */
	public $sha;

	/**
	 * @var int Status
	 */
	public $status;

	/**
	 * @var int ID
	 */
	public $fk_user_creat;

	/**
	 * @var int ID
	 */
	public $fk_user_modif;

	/**
	 * @var string import_key
	 */
	public $import_key;
	// END MODULEBUILDER PROPERTIES


	// If this object has a subtable with lines

	// /**
	//  * @var string    Name of subtable line
	//  */
	public $table_element_line = 'fraispro_receipt_det';

	// /**
	//  * @var string    Field name with ID of parent key if this object has a parent, Or Field name of in child tables to link to this record.
	//  */
	public $fk_element = 'fk_fraispro_receipt';

	// /**
	//  * @var string    Name of subtable class that manage subtable lines
	//  */
	public $class_element_line = 'FraisproReceiptLine';

	// /**
	//  * @var array	List of child tables. To test if we can delete object.
	//  */
	// protected $childtables = array('mychildtable' => array('name'=>'Fraispro', 'fk_element'=>'fk_fraispro_receipt'));

	// /**
	//  * @var array    List of child tables. To know object to delete on cascade.
	//  *               If name matches '@ClassName:FilePathClass:ParentFkFieldName' (the recommended mode) it will
	//  *               call method ClassName->deleteByParentField(parentId, 'ParentFkFieldName') to fetch and delete child object.
	//  *               Using an array like childtables should not be implemented because a child may have other child, so we must only use the method that call deleteByParentField().
	//  */
	protected $childtablesoncascade = array('fraispro_receipt_det');

	// /**
	//  * @var FraisproReceiptLine[]     Array of subtable lines
	//  */
	public $lines = array();



	/**
	 * Constructor
	 *
	 * @param	DoliDB $db Database handler
	 */
	public function __construct(DoliDB $db)
	{
		global $langs;

		$this->db = $db;

		if (!getDolGlobalInt('MAIN_SHOW_TECHNICAL_ID') && isset($this->fields['rowid']) && !empty($this->fields['ref'])) {
			$this->fields['rowid']['visible'] = 0;
		}
		if (!isModEnabled('multicompany') && isset($this->fields['entity'])) {
			$this->fields['entity']['enabled'] = 0;
		}

		// Example to show how to set values of fields definition dynamically
		/*if ($user->hasRight('fraispro', 'Fraispro', 'read')) {
			$this->fields['myfield']['visible'] = 1;
			$this->fields['myfield']['noteditable'] = 0;
		}*/

		// Unset fields that are disabled
		foreach ($this->fields as $key => $val) {
			if (isset($val['enabled']) && empty($val['enabled'])) {
				unset($this->fields[$key]);
			}
		}

		// Translate some data of arrayofkeyval
		if (is_object($langs)) {
			foreach ($this->fields as $key => $val) {
				if (!empty($val['arrayofkeyval']) && is_array($val['arrayofkeyval'])) {
					foreach ($val['arrayofkeyval'] as $key2 => $val2) {
						$this->fields[$key]['arrayofkeyval'][$key2] = $langs->trans($val2);
					}
				}
			}
		}
	}

	/**
	 * Create object into database
	 *
	 * @param	User		$user		User that creates
	 * @param	int<0,1> 	$notrigger	0=launch triggers after, 1=disable triggers
	 * @return	int<-1,max>				Return integer <0 if KO, Id of created object if OK
	 */
	public function create(User $user, $notrigger = 0)
	{
		if ($this->isRefTaken()) {
			return -1;
		}

		$result = $this->createCommon($user, $notrigger);

		// uncomment lines below if you want to validate object after creation
		// if ($result > 0) {
		// $this->fetch($this->id); // needed to retrieve some fields (ie date_creation for masked ref)
		// $resultupdate = $this->validate($user, $notrigger);
		// if ($resultupdate < 0) { return $resultupdate; }
		// }

		return $result;
	}

	/**
	 * Tell if another receipt has the reference of this one: the folder of the files is named after it, both would share it
	 *
	 * @return	bool	True if the reference is taken, the error is then set
	 */
	private function isRefTaken(): bool
	{
		global $langs;

		if (empty($this->ref) || $this->ref == '(PROV)') {
			return false;
		}

		$sql = "SELECT rowid FROM ".$this->db->prefix().$this->table_element." WHERE ref = '".$this->db->escape($this->ref)."' AND rowid <> ".((int) $this->id);
		$resql = $this->db->query($sql);
		if (!$resql || $this->db->num_rows($resql) == 0) {
			return false;
		}

		$langs->load('errors');
		$this->error = $langs->trans('ErrorRefAlreadyExists', $this->ref);
		$this->errors[] = $this->error;

		return true;
	}

	/**
	 * Tell if the user reaches this receipt: they have the right, and it is theirs, one of a user below them, or they have
	 * the right to reach everybody
	 *
	 * @param	User	$user	User asking
	 * @param	string	$right	'read', 'write' or 'delete'
	 * @return	bool			True if the user reaches it
	 */
	public function isReachable(User $user, string $right = 'read'): bool
	{
		return $user->hasRight('fraispro', 'receipt', $right) && fraisproIsAuthorReachable($user, (int) $this->fk_user_creat, 'receipt');
	}

	/**
	 * Tell if the user may delete this receipt. A draft goes with the right to change it
	 *
	 * @param	User	$user	User asking
	 * @return	bool			True if the user may delete it
	 */
	public function isDeletable(User $user): bool
	{
		return $this->isReachable($user, 'delete') || ($this->status == self::STATUS_DRAFT && $this->isReachable($user, 'write'));
	}

	/**
	 * Lock the receipt until the end of the transaction and reload it, before changing it or sending it
	 *
	 * @return bool		False when an expense report already holds the receipt, that does not change any more
	 */
	public function lockUnsent(): bool
	{
		$resql = $this->db->query("SELECT rowid FROM ".$this->db->prefix().$this->table_element." WHERE rowid = ".((int) $this->id)." FOR UPDATE");

		return $resql && $this->fetch($this->id, null, 0, 1) > 0 && !($this->fk_expensereport > 0);
	}

	/**
	 * Get the expense reports of the author of the receipt that still take lines: the drafts, then the refused ones
	 *
	 * @return array<int,array{ref:string,start:int,end:int}>	Reference and period by id
	 */
	public function getOpenExpenseReports(): array
	{
		global $conf;

		require_once DOL_DOCUMENT_ROOT.'/expensereport/class/expensereport.class.php';

		$sql = "SELECT rowid, ref, date_debut, date_fin FROM ".$this->db->prefix()."expensereport";
		$sql .= " WHERE entity = ".((int) $conf->entity)." AND fk_user_author = ".((int) $this->fk_user_creat);
		$sql .= " AND fk_statut IN (".ExpenseReport::STATUS_DRAFT.", ".ExpenseReport::STATUS_REFUSED.")";
		$sql .= " ORDER BY fk_statut ASC, date_debut DESC, rowid DESC";
		$resql = $this->db->query($sql);
		$reports = array();
		while ($resql && ($obj = $this->db->fetch_object($resql))) {
			$reports[(int) $obj->rowid] = array('ref' => $obj->ref, 'start' => (int) $this->db->jdate($obj->date_debut), 'end' => (int) $this->db->jdate($obj->date_fin));
		}

		return $reports;
	}

	/**
	 * Send the receipt to an expense report of its author, with its files. The rights are up to the caller
	 *
	 * @param	User	$user		User sending the receipt
	 * @param	int		$reportId	Expense report to fill, 0 for the one of the period of the receipt, created if there is none
	 * @return	int					Id of the expense report, -1 if KO: nothing is changed and the reasons are in $this->errors
	 */
	public function sendToExpenseReport(User $user, int $reportId = 0): int
	{
		global $langs;

		require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';
		require_once DOL_DOCUMENT_ROOT.'/expensereport/class/expensereport.class.php';

		$langs->loadLangs(array('errors', 'trips', 'fraispro@fraispro'));

		$this->errors = array();
		$report = new ExpenseReport($this->db);
		$copiedFiles = array();

		$this->db->begin();
		if (!$this->fillExpenseReport($user, $report, $reportId, $copiedFiles)) {
			$this->db->rollback();
			foreach ($copiedFiles as $copiedFile) {
				dol_delete_file($copiedFile, 1, 1);
			}
			return -1;
		}
		$this->db->commit();

		foreach ($copiedFiles as $copiedFile) {
			$report->addThumbs($copiedFile);
		}
		// As the card of the expense report does each time a line is added
		if (!getDolGlobalString('MAIN_DISABLE_PDF_AUTOUPDATE') && $report->fetch($report->id) > 0) {
			$report->generateDocument($report->model_pdf, $langs);
		}

		return (int) $report->id;
	}

	/**
	 * Steps of the sending, inside its transaction
	 *
	 * @param	User			$user			User sending the receipt
	 * @param	ExpenseReport	$report			Empty object, loaded with the expense report that takes the receipt
	 * @param	int				$reportId		Expense report asked for, 0 for the one of the period
	 * @param	string[]		$copiedFiles	Filled with the files written in the folder of the expense report
	 * @return	bool							False if KO, with the reasons in $this->errors
	 */
	private function fillExpenseReport(User $user, ExpenseReport $report, int $reportId, array &$copiedFiles): bool
	{
		global $conf, $langs;

		if (!$this->lockUnsent()) {
			$this->errors[] = $langs->trans('FraisproErrorReceiptAlreadySent', $this->ref);
			return false;
		}

		// The most recent file comes first: the one shown beside the form
		$files = dol_dir_list($conf->fraispro->dir_output.'/'.dol_sanitizeFileName($this->ref), 'files', 0, '\.(png|jpe?g|gif|webp|pdf)$', '', 'date', SORT_DESC);
		$lines = $this->getExpenseLines();
		$this->checkExpenseFields($lines, !empty($files));
		if (!empty($this->errors)) {
			return false;
		}

		if ($reportId > 0 && !isset($this->getOpenExpenseReports()[$reportId])) {
			$this->errors[] = $langs->trans('FraisproErrorReportNotOpen');
			return false;
		}
		if ($reportId <= 0) {
			$reportId = $this->getExpenseReportOfPeriod($user);
		}
		if ($reportId <= 0 || $report->fetch($reportId) <= 0) {
			return false;
		}
		if (getDolGlobalString('EXPENSEREPORT_BLOCK_LINE_CREATION_IF_NOT_BETWEEN_DATES') && ($this->date_receipt < $report->date_debut || $this->date_receipt > $report->date_fin)) {
			$this->errors[] = $langs->trans('WarningDateOfLineMustBeInExpenseReportRange');
			return false;
		}

		$fileId = 0;
		$reportDir = $conf->expensereport->dir_output.'/'.dol_sanitizeFileName($report->ref);
		foreach ($files as $file) {
			// The names of the photos are only unique inside a receipt
			$name = dol_sanitizeFileName($this->ref).'_'.$file['name'];
			dol_mkdir($reportDir);
			$copiedFiles[] = $reportDir.'/'.$name;
			$indexId = dol_copy($file['fullname'], $reportDir.'/'.$name) > 0 ? addFileIntoDatabaseIndex($reportDir, $name, $name, 'uploaded', 0, $report) : 0;
			if ($indexId <= 0) {
				$this->errors[] = $langs->trans('FraisproErrorFileNotAttached', $file['name']);
				return false;
			}
			$fileId = $fileId > 0 ? $fileId : $indexId;
		}

		foreach ($lines as $line) {
			$lineId = $report->addline($line['qty'], $line['pu_ttc'], (int) $this->fk_c_type_fees, (string) $line['tva_tx'], $this->date_receipt, $this->description ? $this->description : $this->ref, (int) $this->fk_project, 0, 0, $fileId);
			if ($lineId <= 0) {
				$this->errors[] = $report->error ? $langs->trans($report->error) : $langs->trans('Error');
				return false;
			}
		}

		$this->fk_expensereport = (int) $report->id;
		if ($this->update($user) <= 0) {
			$this->errors[] = $this->error ? $this->error : $langs->trans('Error');
			return false;
		}

		return true;
	}

	/**
	 * Get the lines the receipt adds to an expense report: its own ones, or a single one made of its totals
	 *
	 * @return array<int,array{qty:float,pu_ttc:float,tva_tx:float}>	Empty when the receipt has no amount, or totals that match no VAT rate
	 */
	private function getExpenseLines(): array
	{
		$sql = "SELECT qty, pu_ttc, tva_tx FROM ".$this->db->prefix()."fraispro_receipt_det";
		$sql .= " WHERE fk_fraispro_receipt = ".((int) $this->id)." AND pu_ttc <> 0 ORDER BY rowid ASC";
		$resql = $this->db->query($sql);
		$lines = array();
		while ($resql && ($obj = $this->db->fetch_object($resql))) {
			$lines[] = array('qty' => (float) $obj->qty, 'pu_ttc' => (float) $obj->pu_ttc, 'tva_tx' => (float) $obj->tva_tx);
		}
		if (!empty($lines) || empty((float) $this->total_ttc)) {
			return $lines;
		}

		// Only the amount paid is known: no VAT to claim back
		if (empty((float) $this->total_ht) && empty((float) $this->total_tva)) {
			return array(array('qty' => 1.0, 'pu_ttc' => (float) $this->total_ttc, 'tva_tx' => 0.0));
		}
		if (abs($this->total_ht + $this->total_tva - $this->total_ttc) >= 0.01) {
			return array();
		}

		$closestRate = null;
		$smallestGap = 0.015; // Two roundings to the cent
		foreach (self::VAT_RATES as $rate) {
			$gap = abs($this->total_ttc - $this->total_ttc / (1 + $rate / 100) - $this->total_tva);
			if ($gap < $smallestGap) {
				$closestRate = $rate;
				$smallestGap = $gap;
			}
		}

		return $closestRate === null ? array() : array(array('qty' => 1.0, 'pu_ttc' => (float) $this->total_ttc, 'tva_tx' => (float) $closestRate));
	}

	/**
	 * Check that the receipt holds what an expense report asks for, and add what is missing to $this->errors
	 *
	 * @param	array<int,array{qty:float,pu_ttc:float,tva_tx:float}>	$lines		Lines of the receipt
	 * @param	bool													$hasFile	True if the receipt has a file to attach
	 * @return	void
	 */
	private function checkExpenseFields(array $lines, bool $hasFile): void
	{
		global $langs;

		$requiredFields = array(
			'Date' => !empty($this->date_receipt),
			'Type' => $this->fk_c_type_fees > 0,
			'TotalTTC' => !empty($lines) || !empty((float) $this->total_ttc),
			'Project' => $this->fk_project > 0 || !isModEnabled('project') || !getDolGlobalString('EXPENSEREPORT_PROJECT_IS_REQUIRED'),
			'File' => $hasFile || !getDolGlobalString('EXPENSEREPORT_FILE_IS_REQUIRED')
		);
		foreach ($requiredFields as $label => $isFilled) {
			if (!$isFilled) {
				$this->errors[] = $langs->trans('ErrorFieldRequired', $langs->transnoentitiesnoconv($label));
			}
		}

		if (empty($lines)) {
			if (!empty((float) $this->total_ttc)) {
				$this->errors[] = $langs->trans('FraisproErrorTotalsWithoutRate');
			}
			return;
		}

		$remainingTtc = (float) $this->total_ttc;
		$remainingVat = (float) $this->total_tva;
		foreach ($lines as $line) {
			$lineTtc = (float) price2num($line['qty'] * $line['pu_ttc'], 'MT');
			$remainingTtc -= $lineTtc;
			$remainingVat -= $lineTtc - $lineTtc / (1 + $line['tva_tx'] / 100);
		}
		// The totals are optional when there are lines. The VAT of each line may be a cent away from the one of the receipt
		$isVatWrong = !empty((float) $this->total_tva + (float) $this->total_ht) && abs($remainingVat) > 0.01 * (count($lines) + 1);
		if (!empty((float) $this->total_ttc) && (abs($remainingTtc) >= 0.005 || $isVatWrong)) {
			$this->errors[] = $langs->trans('FraisproErrorLinesDoNotMatchTotals', price($remainingTtc, 0, '', 1, 2, 2), price($remainingVat, 0, '', 1, 2, 2));
		}
	}

	/**
	 * Get the open expense report of the author whose period holds the date of the receipt, or create the one of the month
	 *
	 * @param	User	$user	User sending the receipt
	 * @return	int				Id of the expense report, 0 if KO with the reason in $this->errors
	 */
	private function getExpenseReportOfPeriod(User $user): int
	{
		global $langs;

		foreach ($this->getOpenExpenseReports() as $reportId => $period) {
			if ($this->date_receipt >= $period['start'] && $this->date_receipt <= $period['end']) {
				return $reportId;
			}
		}

		$author = new User($this->db);
		$author->fetch($this->fk_user_creat);

		$year = (int) dol_print_date($this->date_receipt, '%Y');
		$month = (int) dol_print_date($this->date_receipt, '%m');
		$report = new ExpenseReport($this->db);
		$report->fk_user_author = $author->id;
		$report->date_debut = dol_get_first_day($year, $month);
		$report->date_fin = dol_get_last_day($year, $month);

		if (!getDolGlobalString('EXPENSEREPORT_ALLOW_OVERLAPPING_PERIODS')) {
			$overlapId = $report->periodExists($author, $report->date_debut, $report->date_fin);
			if ($overlapId > 0) {
				$overlap = new ExpenseReport($this->db);
				$overlap->fetch($overlapId);
				$this->errors[] = $langs->trans('FraisproErrorPeriodTaken', $overlap->ref);
				return 0;
			}
		}

		// Same default approver as the creation form of the core
		$approverId = getDolGlobalInt('EXPENSEREPORT_DEFAULT_VALIDATOR');
		if ($approverId <= 0) {
			$approverId = (int) ($author->fk_user_expense_validator > 0 ? $author->fk_user_expense_validator : $author->fk_user);
		}
		if (in_array($approverId, (array) $report->fetch_users_approver_expensereport())) {
			$report->fk_user_validator = $approverId;
		}

		$reportId = $report->create($user);
		if ($reportId <= 0) {
			$this->errors[] = $report->error ? $report->error : $langs->trans('Error');
			return 0;
		}

		return $reportId;
	}

	/**
	 * Clone an object into another one
	 *
	 * @param	User 	$user		User that creates
	 * @param	int 	$fromid		Id of object to clone
	 * @return	self|int<-1,-1>		New object created, <0 if KO
	 */
	public function createFromClone(User $user, $fromid)
	{
		global $langs, $extrafields;
		$error = 0;

		dol_syslog(__METHOD__, LOG_DEBUG);

		$object = new self($this->db);

		$this->db->begin();

		// Load source object
		$result = $object->fetchCommon($fromid);
		if ($result > 0 && !empty($object->table_element_line)) {
			$object->fetchLines();
		}

		// get lines so they will be clone
		//foreach($this->lines as $line)
		//	$line->fetch_optionals();

		// Reset some properties
		unset($object->id);
		unset($object->fk_user_creat);
		unset($object->import_key);
		unset($object->fk_expensereport);
		unset($object->fk_facture_fourn);

		// Clear fields
		if (property_exists($object, 'ref')) {
			$object->ref = empty($this->fields['ref']['default']) ? "Copy_Of_".$object->ref : $this->fields['ref']['default'];
		}
		if (property_exists($object, 'label')) {
			$object->label = empty($this->fields['label']['default']) ? $langs->trans("CopyOf")." ".$object->label : $this->fields['label']['default'];
		}
		if (property_exists($object, 'status')) {
			$object->status = self::STATUS_DRAFT;
		}
		if (property_exists($object, 'date_creation')) {
			$object->date_creation = dol_now();
		}
		if (property_exists($object, 'date_modification')) {
			$object->date_modification = null;
		}
		// ...
		// Clear extrafields that are unique
		if (is_array($object->array_options) && count($object->array_options) > 0) {
			$extrafields->fetch_name_optionals_label($this->table_element);
			foreach ($object->array_options as $key => $option) {
				$shortkey = preg_replace('/options_/', '', $key);
				if (!empty($extrafields->attributes[$this->table_element]['unique'][$shortkey])) {
					//var_dump($key);
					//var_dump($clonedObj->array_options[$key]); exit;
					unset($object->array_options[$key]);
				}
			}
		}

		// Create clone
		$object->context['createfromclone'] = 'createfromclone';
		$result = $object->createCommon($user);
		if ($result < 0) {
			$error++;
			$this->setErrorsFromObject($object);
		}

		if (!$error) {
			// copy internal contacts
			if ($this->copy_linked_contact($object, 'internal') < 0) {
				$error++;
			}
		}

		if (!$error) {
			// copy external contacts if same company
			if (!empty($object->socid) && property_exists($this, 'fk_soc') && $this->fk_soc == $object->socid) {
				if ($this->copy_linked_contact($object, 'external') < 0) {
					$error++;
				}
			}
		}

		unset($object->context['createfromclone']);

		// End
		if (!$error) {
			$this->db->commit();
			return $object;
		} else {
			$this->db->rollback();
			return -1;
		}
	}

	/**
	 * Load object in memory from the database
	 *
	 * @param	int    		$id   			Id object
	 * @param	string 		$ref  			Ref
	 * @param	int<0,1>	$noextrafields	0=Default to load extrafields, 1=No extrafields
	 * @param	int<0,1>	$nolines		0=Default to load lines, 1=No lines
	 * @return	int<-1,1>					Return integer <0 if KO, 0 if not found, >0 if OK
	 */
	public function fetch($id, $ref = null, $noextrafields = 0, $nolines = 0)
	{
		$result = $this->fetchCommon($id, $ref, '', $noextrafields);
		if ($result > 0 && !empty($this->table_element_line) && empty($nolines)) {
			$this->fetchLines($noextrafields);
		}
		return $result;
	}

	/**
	 * Load object lines in memory from the database
	 *
	 * @param	int<0,1>	$noextrafields	0=Default to load extrafields, 1=No extrafields
	 * @return 	int<-1,1>					Return integer <0 if KO, 0 if not found, >0 if OK
	 */
	public function fetchLines($noextrafields = 0)
	{
		$this->lines = array();

		$result = $this->fetchLinesCommon('', $noextrafields);
		return $result;
	}


	/**
	 * Load list of objects in memory from the database.
	 * Using a fetchAll() with limit = 0 is a very bad practice. Instead try to forge yourself an optimized SQL request with
	 * your own loop with start and stop pagination.
	 *
	 * @param	string		$sortorder	Sort Order
	 * @param	string		$sortfield	Sort field
	 * @param	int<0,max>	$limit		Limit the number of lines returned
	 * @param	int<0,max>	$offset		Offset
	 * @param	string		$filter		Filter as an Universal Search string.
	 *                                  Example: '((client:=:1) OR ((client:>=:2) AND (client:<=:3))) AND (client:!=:8) AND (nom:like:'a%')'
	 * @param	string		$filtermode	No longer used
	 * @return	array<int,self>|int<-1,-1>	 <0 if KO, array of pages if OK
	 */
	public function fetchAll($sortorder = '', $sortfield = '', $limit = 1000, $offset = 0, string $filter = '', $filtermode = 'AND')
	{
		dol_syslog(__METHOD__, LOG_DEBUG);

		$records = array();

		$sql = "SELECT ";
		$sql .= $this->getFieldList('t');
		$sql .= " FROM ".$this->db->prefix().$this->table_element." as t";
		if (!empty($this->isextrafieldmanaged) && $this->isextrafieldmanaged == 1) {
			$sql .= " LEFT JOIN ".$this->db->prefix().$this->table_element."_extrafields as te ON te.fk_object = t.rowid";
		}
		if (!empty($this->ismultientitymanaged) && (int) $this->ismultientitymanaged == 1) {
			$sql .= " WHERE t.entity IN (".getEntity($this->element).")";
		} elseif (preg_match('/^\w+@\w+$/', (string) $this->ismultientitymanaged)) {
			$tmparray = explode('@', (string) $this->ismultientitymanaged);
			$sql .= " LEFT JOIN ".$this->db->prefix().$tmparray[1]." as pt ON t.".$this->db->sanitize($tmparray[0])." = pt.rowid";
			$sql .= " WHERE pt.entity IN (".getEntity($this->element).")";
		} else {
			$sql .= " WHERE 1 = 1";
		}

		// Manage filter
		$errormessage = '';
		$sql .= forgeSQLFromUniversalSearchCriteria($filter, $errormessage);
		if ($errormessage) {
			$this->errors[] = $errormessage;
			dol_syslog(__METHOD__.' '.implode(',', $this->errors), LOG_ERR);
			return -1;
		}

		if (!empty($sortfield)) {
			$sql .= $this->db->order($sortfield, $sortorder);
		}
		if (!empty($limit)) {
			$sql .= $this->db->plimit($limit, $offset);
		}

		$resql = $this->db->query($sql);
		if ($resql) {
			$num = $this->db->num_rows($resql);
			$i = 0;
			while ($i < ($limit ? min($limit, $num) : $num)) {
				$obj = $this->db->fetch_object($resql);

				$record = new self($this->db);
				$record->setVarsFromFetchObj($obj);

				if (!empty($record->isextrafieldmanaged)) {
					$record->fetch_optionals();
				}

				$records[$record->id] = $record;

				$i++;
			}
			$this->db->free($resql);

			return $records;
		} else {
			$this->errors[] = 'Error '.$this->db->lasterror();
			dol_syslog(__METHOD__.' '.implode(',', $this->errors), LOG_ERR);

			return -1;
		}
	}

	/**
	 * Update object into database
	 *
	 * @param	User		$user		User that modifies
	 * @param	int<0,1>	$notrigger	0=launch triggers after, 1=disable triggers
	 * @return	int<-1,1>				Return integer <0 if KO, >0 if OK
	 */
	public function update(User $user, $notrigger = 0)
	{
		if ($this->isRefTaken()) {
			return -1;
		}

		return $this->updateCommon($user, $notrigger);
	}

	/**
	 * Delete object in database
	 *
	 * @param	User		$user		User that deletes
	 * @param	int<0,1> 	$notrigger	0=launch triggers, 1=disable triggers
	 * @return	int<-1,1>				Return integer <0 if KO, >0 if OK
	 */
	public function delete(User $user, $notrigger = 0)
	{
		$result = $this->deleteCommon($user, $notrigger);
		if ($result > 0) {
			$this->deleteFiles();
		}

		return $result;
	}

	/**
	 * Delete the files of the receipt: its number goes to the next one, that would show them. The core looks for them
	 * under the name of the object, the module keeps them under its own one
	 *
	 * @return void
	 */
	private function deleteFiles(): void
	{
		global $conf;

		require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';

		$folder = dol_sanitizeFileName($this->ref);
		if (trim($folder, '. ') === '') {
			return;
		}

		// The photos, then the files of the Documents tab
		foreach (array($folder, 'fraisproreceipt/'.$folder) as $path) {
			// Not recursive: the reference can be typed, and be the name of a folder holding the ones of other receipts
			foreach (array($path.'/thumbs', $path) as $directory) {
				$directory = $conf->fraispro->dir_output.'/'.$directory;
				foreach (dol_dir_list($directory, 'files') as $file) {
					dol_delete_file($file['fullname'], 1, 1);
				}
				if (dol_is_dir($directory)) {
					dol_delete_dir($directory, 1);
				}
			}
		}
	}

	/**
	 *  Delete a line of object in database
	 *
	 *	@param	User		$user		User that delete
	 *  @param	int			$idline		Id of line to delete
	 *  @param	int<0,1>	$notrigger	0=launch triggers after, 1=disable triggers
	 *  @return	int<-2,1>				>0 if OK, <0 if KO
	 */
	public function deleteLine(User $user, $idline, $notrigger = 0)
	{
		if ($this->status < 0) {
			$this->error = 'ErrorDeleteLineNotAllowedByObjectStatus';
			return -2;
		}

		return $this->deleteLineCommon($user, $idline, $notrigger);
	}


	/**
	 *	Validate object
	 *
	 *	@param	User		$user		User making status change
	 *  @param	int<0,1>	$notrigger	1=Does not execute triggers, 0= execute triggers
	 *	@return	int<-1,1>				Return integer <=0 if OK, 0=Nothing done, >0 if KO
	 */
	public function validate($user, $notrigger = 0)
	{
		global $conf;

		require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';

		$error = 0;

		// Protection
		if ($this->status == self::STATUS_VALIDATED) {
			dol_syslog(get_class($this)."::validate action abandoned: already validated", LOG_WARNING);
			return 0;
		}

		/* if (! ((!getDolGlobalInt('MAIN_USE_ADVANCED_PERMS') && $user->hasRight('fraispro', 'Fraispro', 'write'))
		 || (getDolGlobalInt('MAIN_USE_ADVANCED_PERMS') && $user->hasRight('fraispro', 'myobject_advance', 'validate')))
		 {
		 $this->error='NotEnoughPermissions';
		 dol_syslog(get_class($this)."::valid ".$this->error, LOG_ERR);
		 return -1;
		 }*/

		$now = dol_now();

		$this->db->begin();

		// Define new ref
		if (!$error && (preg_match('/^[\(]?PROV/i', $this->ref) || empty($this->ref))) { // empty should not happened, but when it occurs, the test save life
			$num = $this->getNextNumRef();
		} else {
			$num = $this->ref;
		}
		$this->newref = $num;

		if (!empty($num)) {
			// Validate
			$sql = "UPDATE ".$this->db->prefix().$this->table_element;
			$sql .= " SET ";
			if (!empty($this->fields['ref'])) {
				$sql .= " ref = '".$this->db->escape($num)."',";
			}
			$sql .= " status = ".self::STATUS_VALIDATED;
			if (!empty($this->fields['date_validation'])) {
				$sql .= ", date_validation = '".$this->db->idate($now)."'";
			}
			if (!empty($this->fields['fk_user_valid'])) {
				$sql .= ", fk_user_valid = ".((int) $user->id);
			}
			$sql .= " WHERE rowid = ".((int) $this->id);

			dol_syslog(get_class($this)."::validate()", LOG_DEBUG);
			$resql = $this->db->query($sql);
			if (!$resql) {
				dol_print_error($this->db);
				$this->error = $this->db->lasterror();
				$error++;
			}

			if (!$error && !$notrigger) {
				// Call trigger
				$result = $this->call_trigger('MYOBJECT_VALIDATE', $user);
				if ($result < 0) {
					$error++;
				}
				// End call triggers
			}
		}

		if (!$error) {
			$this->oldref = $this->ref;

			// Rename directory if dir was a temporary ref
			if (preg_match('/^[\(]?PROV/i', $this->ref)) {
				// Now we rename also files into index
				$sql = 'UPDATE '.$this->db->prefix()."ecm_files set filename = CONCAT('".$this->db->escape($this->newref)."', SUBSTR(filename, ".(strlen($this->ref) + 1).")), filepath = 'Fraispro/".$this->db->escape($this->newref)."'";
				$sql .= " WHERE filename LIKE '".$this->db->escape($this->ref)."%' AND filepath = 'Fraispro/".$this->db->escape($this->ref)."' and entity = ".$conf->entity;
				$resql = $this->db->query($sql);
				if (!$resql) {
					$error++;
					$this->error = $this->db->lasterror();
				}
				$sql = 'UPDATE '.$this->db->prefix()."ecm_files set filepath = 'Fraispro/".$this->db->escape($this->newref)."'";
				$sql .= " WHERE filepath = 'Fraispro/".$this->db->escape($this->ref)."' and entity = ".$conf->entity;
				$resql = $this->db->query($sql);
				if (!$resql) {
					$error++;
					$this->error = $this->db->lasterror();
				}

				// We rename directory ($this->ref = old ref, $num = new ref) in order not to lose the attachments
				$oldref = dol_sanitizeFileName($this->ref);
				$newref = dol_sanitizeFileName($num);
				$dirsource = $conf->fraispro->dir_output.'/Fraispro/'.$oldref;
				$dirdest = $conf->fraispro->dir_output.'/Fraispro/'.$newref;
				if (!$error && file_exists($dirsource)) {
					dol_syslog(get_class($this)."::validate() rename dir ".$dirsource." into ".$dirdest);

					if (@rename($dirsource, $dirdest)) {
						dol_syslog("Rename ok");
						// Rename docs starting with $oldref with $newref
						$listoffiles = dol_dir_list($conf->fraispro->dir_output.'/Fraispro/'.$newref, 'files', 1, '^'.preg_quote($oldref, '/'));
						foreach ($listoffiles as $fileentry) {
							$dirsource = $fileentry['name'];
							$dirdest = preg_replace('/^'.preg_quote($oldref, '/').'/', $newref, $dirsource);
							$dirsource = $fileentry['path'].'/'.$dirsource;
							$dirdest = $fileentry['path'].'/'.$dirdest;
							@rename($dirsource, $dirdest);
						}
					}
				}
			}
		}

		// Set new ref and current status
		if (!$error) {
			$this->ref = $num;
			$this->status = self::STATUS_VALIDATED;
		}

		if (!$error) {
			$this->db->commit();
			return 1;
		} else {
			$this->db->rollback();
			return -1;
		}
	}


	/**
	 *	Set draft status
	 *
	 *	@param	User		$user		Object user that modify
	 *  @param	int<0,1>	$notrigger	1=Does not execute triggers, 0=Execute triggers
	 *	@return	int<0,1>				Return integer <0 if KO, >0 if OK
	 */
	public function setDraft($user, $notrigger = 0)
	{
		// Protection
		if ($this->status <= self::STATUS_DRAFT) {
			return 0;
		}

		/* if (! ((!getDolGlobalInt('MAIN_USE_ADVANCED_PERMS') && $user->hasRight('fraispro','write'))
		 || (getDolGlobalInt('MAIN_USE_ADVANCED_PERMS') && $user->hasRight('fraispro','fraispro_advance','validate'))))
		 {
		 $this->error='Permission denied';
		 return -1;
		 }*/

		return $this->setStatusCommon($user, self::STATUS_DRAFT, $notrigger, 'FRAISPRO_MYOBJECT_UNVALIDATE');
	}

	/**
	 *	Set cancel status
	 *
	 *	@param	User		$user		Object user that modify
	 *  @param	int<0,1>	$notrigger	1=Does not execute triggers, 0=Execute triggers
	 *	@return	int<-1,1>				Return integer <0 if KO, 0=Nothing done, >0 if OK
	 */
	public function cancel($user, $notrigger = 0)
	{
		// Protection
		if ($this->status != self::STATUS_VALIDATED) {
			return 0;
		}

		/* if (! ((!getDolGlobalInt('MAIN_USE_ADVANCED_PERMS') && $user->hasRight('fraispro','write'))
		 || (getDolGlobalInt('MAIN_USE_ADVANCED_PERMS') && $user->hasRight('fraispro','fraispro_advance','validate'))))
		 {
		 $this->error='Permission denied';
		 return -1;
		 }*/

		return $this->setStatusCommon($user, self::STATUS_CANCELED, $notrigger, 'FRAISPRO_MYOBJECT_CANCEL');
	}

	/**
	 *	Set back to validated status
	 *
	 *	@param	User		$user			Object user that modify
	 *  @param	int<0,1>	$notrigger		1=Does not execute triggers, 0=Execute triggers
	 *	@return	int<-1,1>					Return integer <0 if KO, 0=Nothing done, >0 if OK
	 */
	public function reopen($user, $notrigger = 0)
	{
		// Protection
		if ($this->status == self::STATUS_VALIDATED) {
			return 0;
		}

		/*if (! ((!getDolGlobalInt('MAIN_USE_ADVANCED_PERMS') && $user->hasRight('fraispro','write'))
		 || (getDolGlobalInt('MAIN_USE_ADVANCED_PERMS') && $user->hasRight('fraispro','fraispro_advance','validate'))))
		 {
		 $this->error='Permission denied';
		 return -1;
		 }*/

		return $this->setStatusCommon($user, self::STATUS_VALIDATED, $notrigger, 'FRAISPRO_MYOBJECT_REOPEN');
	}

	/**
	 * getTooltipContentArray
	 *
	 * @param	array<string,string> 	$params 	Params to construct tooltip data
	 * @since 	v18
	 * @return	array{optimize?:string,picto?:string,ref?:string}
	 */
	public function getTooltipContentArray($params)
	{
		global $langs;

		$datas = [];

		if (getDolGlobalInt('MAIN_OPTIMIZEFORTEXTBROWSER')) {
			return ['optimize' => $langs->trans("ShowMyObject")];
		}
		$datas['picto'] = img_picto('', $this->picto).' <u>'.$langs->trans("Fraispro").'</u>';
		if (isset($this->status)) {
			$datas['picto'] .= ' '.$this->getLibStatut(5);
		}
		if (property_exists($this, 'ref')) {
			$datas['ref'] = '<br><b>'.$langs->trans('Ref').':</b> '.$this->ref;
		}
		if (property_exists($this, 'label')) {
			$datas['label'] = '<br>'.$langs->trans('Label').':</b> '.$this->label;
		}

		return $datas;
	}

	/**
	 *  Return a link to the object card (with optionally the picto)
	 *
	 *  @param	int     $withpicto                  Include picto in link (0=No picto, 1=Include picto into link, 2=Only picto)
	 *  @param	string  $option                     On what the link point to ('nolink', ...)
	 *  @param	int     $notooltip                  1=Disable tooltip
	 *  @param	string  $morecss                    Add more css on link
	 *  @param	int     $save_lastsearch_value      -1=Auto, 0=No save of lastsearch_values when clicking, 1=Save lastsearch_values whenclicking
	 *  @return	string                              String with URL
	 */
	public function getNomUrl($withpicto = 0, $option = '', $notooltip = 0, $morecss = '', $save_lastsearch_value = -1)
	{
		global $conf, $langs, $hookmanager;

		if (!empty($conf->dol_no_mouse_hover)) {
			$notooltip = 1; // Force disable tooltips
		}

		$result = '';
		$params = [
			'id' => (string) $this->id,
			'objecttype' => $this->element.($this->module ? '@'.$this->module : ''),
			'option' => $option,
		];
		$classfortooltip = 'classfortooltip';
		$dataparams = '';
		if (getDolGlobalInt('MAIN_ENABLE_AJAX_TOOLTIP')) {
			$classfortooltip = 'classforajaxtooltip';
			$dataparams = ' data-params="'.dol_escape_htmltag(json_encode($params)).'"';
			$label = '';
		} else {
			$label = implode($this->getTooltipContentArray($params));
		}

		$url = dol_buildpath('/fraispro/fraisproreceipt_card.php', 1).'?id='.$this->id;

		if ($option !== 'nolink') {
			// Add param to save lastsearch_values or not
			$add_save_lastsearch_values = ($save_lastsearch_value == 1 ? 1 : 0);
			if ($save_lastsearch_value == -1 && isset($_SERVER["PHP_SELF"]) && preg_match('/list\.php/', $_SERVER["PHP_SELF"])) {
				$add_save_lastsearch_values = 1;
			}
			if ($url && $add_save_lastsearch_values) {
				$url .= '&save_lastsearch_values=1';
			}
		}

		$linkclose = '';
		if (empty($notooltip)) {
			if (getDolGlobalInt('MAIN_OPTIMIZEFORTEXTBROWSER')) {
				$label = $langs->trans("ShowMyObject");
				$linkclose .= ' alt="'.dolPrintHTMLForAttribute($label).'"';
			}
			$linkclose .= ($label ? ' title="'.dolPrintHTMLForAttribute($label).'"' : ' title="tocomplete"');
			$linkclose .= $dataparams.' class="'.$classfortooltip.($morecss ? ' '.$morecss : '').'"';
		} else {
			$linkclose = ($morecss ? ' class="'.$morecss.'"' : '');
		}

		if ($option == 'nolink' || empty($url)) {
			$linkstart = '<span';
		} else {
			$linkstart = '<a href="'.$url.'"';
		}
		$linkstart .= $linkclose.'>';
		if ($option == 'nolink' || empty($url)) {
			$linkend = '</span>';
		} else {
			$linkend = '</a>';
		}

		$result .= $linkstart;

		if (empty($this->showphoto_on_popup)) {
			if ($withpicto) {
				$result .= img_object(($notooltip ? '' : $label), ($this->picto ? $this->picto : 'generic'), (($withpicto != 2) ? 'class="paddingright"' : ''), 0, 0, $notooltip ? 0 : 1);
			}
		} else {
			if ($withpicto) {
				require_once DOL_DOCUMENT_ROOT.'/core/lib/files.lib.php';

				list($class, $module) = explode('@', $this->picto);
				$upload_dir = $conf->$module->multidir_output[$conf->entity]."/$class/".dol_sanitizeFileName($this->ref);
				$filearray = dol_dir_list($upload_dir, "files");
				$filename = $filearray[0]['name'];
				if (!empty($filename)) {
					$pospoint = strpos($filearray[0]['name'], '.');

					$pathtophoto = $class.'/'.$this->ref.'/thumbs/'.substr($filename, 0, $pospoint).'_mini'.substr($filename, $pospoint);
					if (!getDolGlobalString(strtoupper($module.'_'.$class).'_FORMATLISTPHOTOSASUSERS')) {
						$result .= '<div class="floatleft inline-block valignmiddle divphotoref"><div class="photoref"><img class="photo'.$module.'" alt="No photo" border="0" src="'.DOL_URL_ROOT.'/viewimage.php?modulepart='.$module.'&entity='.$conf->entity.'&file='.urlencode($pathtophoto).'"></div></div>';
					} else {
						$result .= '<div class="floatleft inline-block valignmiddle divphotoref"><img class="photouserphoto userphoto" alt="No photo" border="0" src="'.DOL_URL_ROOT.'/viewimage.php?modulepart='.$module.'&entity='.$conf->entity.'&file='.urlencode($pathtophoto).'"></div>';
					}

					$result .= '</div>';
				} else {
					$result .= img_object(($notooltip ? '' : $label), ($this->picto ? $this->picto : 'generic'), ($notooltip ? (($withpicto != 2) ? 'class="paddingright"' : '') : 'class="'.(($withpicto != 2) ? 'paddingright ' : '').'"'), 0, 0, $notooltip ? 0 : 1);
				}
			}
		}

		if ($withpicto != 2) {
			$result .= $this->ref;
		}

		$result .= $linkend;
		//if ($withpicto != 2) $result.=(($addlabel && $this->label) ? $sep . dol_trunc($this->label, ($addlabel > 1 ? $addlabel : 0)) : '');

		global $action, $hookmanager;
		$hookmanager->initHooks(array($this->element.'dao'));
		$parameters = array('id' => $this->id, 'getnomurl' => &$result);
		$reshook = $hookmanager->executeHooks('getNomUrl', $parameters, $this, $action); // Note that $action and $object may have been modified by some hooks
		if ($reshook > 0) {
			$result = $hookmanager->resPrint;
		} else {
			$result .= $hookmanager->resPrint;
		}

		return $result;
	}

	/**
	 *	Return a thumb for kanban views
	 *
	 *	@param	string	    			$option		Where point the link (0=> main card, 1,2 => shipment, 'nolink'=>No link)
	 *  @param	?array<string,mixed>	$arraydata	Array of data
	 *  @return	string								HTML Code for Kanban thumb.
	 */
	public function getKanbanView($option = '', $arraydata = null)
	{
		global $conf, $langs;

		$selected = (empty($arraydata['selected']) ? 0 : $arraydata['selected']);

		$return = '<div class="box-flex-item box-flex-grow-zero">';
		$return .= '<div class="info-box info-box-sm">';
		$return .= '<span class="info-box-icon bg-infobox-action">';
		$return .= img_picto('', $this->picto);
		$return .= '</span>';
		$return .= '<div class="info-box-content">';
		$return .= '<span class="info-box-ref inline-block tdoverflowmax150 valignmiddle">'.(method_exists($this, 'getNomUrl') ? $this->getNomUrl() : $this->ref).'</span>';
		if ($selected >= 0) {
			$return .= '<input id="cb'.$this->id.'" class="flat checkforselect fright" type="checkbox" name="toselect[]" value="'.$this->id.'"'.($selected ? ' checked="checked"' : '').'>';
		}
		if (property_exists($this, 'label')) {
			$return .= ' <div class="inline-block opacitymedium valignmiddle tdoverflowmax100">'.$this->label.'</div>';
		}
		if (property_exists($this, 'thirdparty') && is_object($this->thirdparty)) {
			$return .= '<br><div class="info-box-ref tdoverflowmax150">'.$this->thirdparty->getNomUrl(1).'</div>';
		}
		if (property_exists($this, 'amount')) {
			$return .= '<br>';
			$return .= '<span class="info-box-label amount">'.price($this->amount, 0, $langs, 1, -1, -1, $conf->currency).'</span>';
		}
		if (method_exists($this, 'getLibStatut')) {
			$return .= '<br><div class="info-box-status">'.$this->getLibStatut(3).'</div>';
		}
		$return .= '</div>';
		$return .= '</div>';
		$return .= '</div>';

		return $return;
	}

	/**
	 *  Return the label of the status
	 *
	 *  @param	int<0,6>	$mode          0=long label, 1=short label, 2=Picto + short label, 3=Picto, 4=Picto + long label, 5=Short label + Picto, 6=Long label + Picto
	 *  @return	string 			       Label of status
	 */
	public function getLabelStatus($mode = 0)
	{
		return $this->LibStatut($this->status, $mode);
	}

	/**
	 *  Return the label of the status
	 *
	 *  @param	int<0,6>	$mode	0=long label, 1=short label, 2=Picto + short label, 3=Picto, 4=Picto + long label, 5=Short label + Picto, 6=Long label + Picto
	 *  @return	string				Label of status
	 */
	public function getLibStatut($mode = 0)
	{
		return $this->LibStatut($this->status, $mode);
	}

	// phpcs:disable PEAR.NamingConventions.ValidFunctionName.ScopeNotCamelCaps
	/**
	 *  Return the label of a given status
	 *
	 *  @param	int			$status		Id status
	 *  @param	int<0,6>	$mode		0=long label, 1=short label, 2=Picto + short label, 3=Picto, 4=Picto + long label, 5=Short label + Picto, 6=Long label + Picto
	 *  @return	string					Label of status
	 */
	public function LibStatut($status, $mode = 0)
	{
		// phpcs:enable
		if (is_null($status)) {
			return '';
		}

		if (empty($this->labelStatus) || empty($this->labelStatusShort)) {
			global $langs;
			//$langs->load("fraispro@fraispro");
			$this->labelStatus[self::STATUS_DRAFT] = $langs->transnoentitiesnoconv('Draft');
			$this->labelStatus[self::STATUS_VALIDATED] = $langs->transnoentitiesnoconv('Enabled');
			$this->labelStatus[self::STATUS_CANCELED] = $langs->transnoentitiesnoconv('Disabled');
			$this->labelStatusShort[self::STATUS_DRAFT] = $langs->transnoentitiesnoconv('Draft');
			$this->labelStatusShort[self::STATUS_VALIDATED] = $langs->transnoentitiesnoconv('Enabled');
			$this->labelStatusShort[self::STATUS_CANCELED] = $langs->transnoentitiesnoconv('Disabled');
		}

		$statusType = 'status'.$status;
		//if ($status == self::STATUS_VALIDATED) $statusType = 'status1';
		if ($status == self::STATUS_CANCELED) {
			$statusType = 'status6';
		}

		return dolGetStatus($this->labelStatus[$status], $this->labelStatusShort[$status], '', $statusType, $mode);
	}

	/**
	 *	Load the info information in the object
	 *
	 *	@param	int		$id       Id of object
	 *	@return	void
	 */
	public function info($id)
	{
		$sql = "SELECT rowid,";
		$sql .= " date_creation as datec, tms as datem";
		if (!empty($this->fields['date_validation'])) {
			$sql .= ", date_validation as datev";
		}
		if (!empty($this->fields['fk_user_creat'])) {
			$sql .= ", fk_user_creat";
		}
		if (!empty($this->fields['fk_user_modif'])) {
			$sql .= ", fk_user_modif";
		}
		if (!empty($this->fields['fk_user_valid'])) {
			$sql .= ", fk_user_valid";
		}
		$sql .= " FROM ".$this->db->prefix().$this->table_element." as t";
		$sql .= " WHERE t.rowid = ".((int) $id);

		$result = $this->db->query($sql);
		if ($result) {
			if ($this->db->num_rows($result)) {
				$obj = $this->db->fetch_object($result);

				$this->id = $obj->rowid;

				if (!empty($this->fields['fk_user_creat'])) {
					$this->user_creation_id = $obj->fk_user_creat;
				}
				if (!empty($this->fields['fk_user_modif'])) {
					$this->user_modification_id = $obj->fk_user_modif;
				}
				if (!empty($this->fields['fk_user_valid'])) {
					$this->user_validation_id = $obj->fk_user_valid;
				}
				$this->date_creation     = $this->db->jdate($obj->datec);
				$this->date_modification = empty($obj->datem) ? '' : $this->db->jdate($obj->datem);
				if (!empty($obj->datev)) {
					$this->date_validation   = empty($obj->datev) ? '' : $this->db->jdate($obj->datev);
				}
			}

			$this->db->free($result);
		} else {
			dol_print_error($this->db);
		}
	}

	/**
	 * Initialize object with example values
	 * Id must be 0 if object instance is a specimen
	 *
	 * @return	int
	 */
	public function initAsSpecimen()
	{
		// Set here init that are not commonf fields
		// $this->property1 = ...
		// $this->property2 = ...

		return $this->initAsSpecimenCommon();
	}

	/**
	 * 	Create an array of lines
	 *
	 * 	@return	CommonObjectLine[]|int		array of lines if OK, <0 if KO
	 */
	public function getLinesArray()
	{
		$this->lines = array();

		$result = $this->fetchLines();

		return $result < 0 ? $result : $this->lines;
	}

	/**
	 *  Returns the reference to the following non used object depending on the active numbering module.
	 *
	 *  @return	string      		Object free reference
	 */
	public function getNextNumRef()
	{
		global $langs, $conf;
		$langs->load("fraispro@fraispro");

		if (!getDolGlobalString('FRAISPRO_FRAISPRORECEIPT_ADDON')) {
			$conf->global->FRAISPRO_FRAISPRORECEIPT_ADDON = 'mod_fraisproreceipt_standard';
		}

		if (getDolGlobalString('FRAISPRO_FRAISPRORECEIPT_ADDON')) {
			$mybool = false;

			$file = getDolGlobalString('FRAISPRO_FRAISPRORECEIPT_ADDON').".php";
			$classname = getDolGlobalString('FRAISPRO_FRAISPRORECEIPT_ADDON');

			// Include file with class
			$dirmodels = array_merge(array('/'), (array) $conf->modules_parts['models']);
			foreach ($dirmodels as $reldir) {
				$dir = dol_buildpath($reldir."core/modules/fraispro/");

				// Load file with numbering class (if found)
				$mybool = $mybool || @include_once $dir.$file;
			}

			if (!$mybool) {
				dol_print_error(null, "Failed to include file ".$file);
				return '';
			}

			if (class_exists($classname)) {
				$obj = new $classname();
				'@phan-var-force ModeleNumRefFraispro $obj';
				$numref = $obj->getNextValue($this);

				if ($numref != '' && $numref != '-1') {
					return $numref;
				} else {
					$this->error = $obj->error;
					//dol_print_error($this->db,get_class($this)."::getNextNumRef ".$obj->error);
					return "";
				}
			} else {
				print $langs->trans("Error")." ".$langs->trans("ClassNotFound").' '.$classname;
				return "";
			}
		} else {
			print $langs->trans("ErrorNumberingModuleNotSetup", $this->element);
			return "";
		}
	}

	/**
	 *  Create a document onto disk according to template module.
	 *
	 *  @param	string		$modele			Force template to use ('' to not force)
	 *  @param	Translate	$outputlangs	object lang a utiliser pour traduction
	 *  @param	int<0,1>	$hidedetails    Hide details of lines
	 *  @param	int<0,1>	$hidedesc       Hide description
	 *  @param	int<0,1>	$hideref        Hide ref
	 *  @param	?array<string,string>  $moreparams     Array to provide more information
	 *  @return	int         				0 if KO, 1 if OK
	 */
	public function generateDocument($modele, $outputlangs, $hidedetails = 0, $hidedesc = 0, $hideref = 0, $moreparams = null)
	{
		global $langs;

		$result = 0;
		$includedocgeneration = 0;

		$langs->load("fraispro@fraispro");

		if (!dol_strlen($modele)) {
			$modele = 'standard_fraispro';

			if (!empty($this->model_pdf)) {
				$modele = $this->model_pdf;
			} elseif (getDolGlobalString('FRAISPRO_ADDON_PDF')) {
				$modele = getDolGlobalString('FRAISPRO_ADDON_PDF');
			}
		}

		$modelpath = "core/modules/fraispro/doc/";

		if ($includedocgeneration && !empty($modele)) {
			$result = $this->commonGenerateDocument($modelpath, $modele, $outputlangs, $hidedetails, $hidedesc, $hideref, $moreparams);
		}

		return $result;
	}

	public function addline($qty = 1, $pu_ttc = 0, $fk_c_type_fees = 0, $vatrate = 0, $date = '', $comments = '', $fk_project = 0)
	{
		global $user;
		$line = new FraisproReceiptLine($this->db);
		$line->fk_fraispro_receipt = $this->id;
		$line->qty = $qty;
		$line->pu_ttc = $pu_ttc;
        if ($vatrate > 0) {
            $line->subprice = $pu_ttc / (1 + ($vatrate / 100)); // calcul HT
        } else {
            $line->subprice = $pu_ttc;
        }
        $line->pu_ht = $line->subprice;
        $line->total_ht = (float) price2num($line->pu_ht * $qty, 'MT');
        $line->total_ttc = (float) price2num($line->pu_ttc * $qty, 'MT');
        $line->total_tva = $line->total_ttc - $line->total_ht;
		$line->fk_c_type_fees = $fk_c_type_fees;
		$line->tva_tx = $vatrate;
		$line->date = $date;
		$line->comments = $comments;
		$line->fk_projet = $fk_project;
		$res = $line->insert($user);
		if ($res > 0) {
			$this->update_price(1, 'auto');
		}
		return $res;
	}

    public function update_price($exclspec = 0, $roundingadjust = 'auto', $nodatabaseupdate = 0, $seller = null)
    {
        global $user, $langs, $conf;
        $id = $this->id;
        if (!$id) return -1;
        
        $total_ht = 0;
        $total_tva = 0;
        $total_ttc = 0;

        $this->fetchLines();
        
        if (is_array($this->lines)) {
            foreach ($this->lines as $line) {
                $total_ht += $line->total_ht;
                $total_tva += $line->total_tva;
                $total_ttc += $line->total_ttc;
            }
        }

        $this->total_ht = $total_ht;
        $this->total_tva = $total_tva;
        $this->total_ttc = $total_ttc;
        
        $sql = 'UPDATE ' . MAIN_DB_PREFIX . 'fraispro_receipt SET total_ht = ' . $total_ht . ', total_tva = ' . $total_tva . ', total_ttc = ' . $total_ttc . ' WHERE rowid = ' . $id;
        $this->db->query($sql);
        
        return 1;
    }

	/**
	 * Return validation test result for a field.
	 * Need MAIN_ACTIVATE_VALIDATION_RESULT to be called.
	 *
	 * @param   array<string,array{type:string,label:string,enabled:int<0,2>|string,position:int,notnull?:int,visible:int<-2,5>|string,noteditable?:int<0,1>,default?:int<0,1>|string,index?:int,foreignkey?:string,searchall?:int<0,1>,isameasure?:int<0,1>,css?:string,csslist?:string,help?:string,showoncombobox?:int<0,2>,disabled?:int<0,1>,arrayofkeyval?:array<int|string,string>,comment?:string,validate?:int<0,1>}>  $fields Array of properties of field to show
	 * @param	string  $fieldKey            Key of attribute
	 * @param	string  $fieldValue          value of attribute
	 * @return	bool 						Return false if fail, true on success, set $this->error for error message
	 */
	public function validateField($fields, $fieldKey, $fieldValue)
	{
		// Add your own validation rules here.
		// ...

		return parent::validateField($fields, $fieldKey, $fieldValue);
	}

	/**
	 * Action executed by scheduler
	 * CAN BE A CRON TASK. In such a case, parameters come from the schedule job setup field 'Parameters'
	 * Use public function doScheduledJob($param1, $param2, ...) to get parameters
	 *
	 * @return	int			0 if OK, <>0 if KO (this function is used also by cron so only 0 is OK)
	 */
	public function doScheduledJob()
	{
		//global $conf, $langs;

		//$conf->global->SYSLOG_FILE = 'DOL_DATA_ROOT/dolibarr_mydedicatedlogfile.log';

		$error = 0;
		$this->output = '';
		$this->error = '';

		dol_syslog(__METHOD__." start", LOG_INFO);

		$now = dol_now();

		$this->db->begin();

		// ...

		$this->db->commit();

		dol_syslog(__METHOD__." end", LOG_INFO);

		return $error;
	}
}


require_once DOL_DOCUMENT_ROOT.'/core/class/commonobjectline.class.php';

/**
 * Class FraisproReceiptLine
 */
class FraisproReceiptLine extends CommonObjectLine
{
	public $table_element = 'fraispro_receipt_det';
	public $element = 'fraispro_receipt_line';
	public $parent_element = 'fraispro_receipt';
	public $fk_parent_attribute = 'fk_fraispro_receipt';

	/**
	 * Columns read by the core when it loads the lines of a receipt
	 */
	public $fields = array(
		'rowid' => array('type' => 'integer', 'label' => 'TechnicalID', 'enabled' => 1, 'position' => 1, 'notnull' => 1, 'visible' => 0),
		'fk_fraispro_receipt' => array('type' => 'integer', 'label' => 'FraisproReceipt', 'enabled' => 1, 'position' => 5, 'notnull' => 1, 'visible' => 0),
		'fk_c_type_fees' => array('type' => 'integer', 'label' => 'Type', 'enabled' => 1, 'position' => 10, 'notnull' => -1, 'visible' => 1),
		'date' => array('type' => 'date', 'label' => 'Date', 'enabled' => 1, 'position' => 20, 'notnull' => -1, 'visible' => 1),
		'comments' => array('type' => 'text', 'label' => 'Description', 'enabled' => 1, 'position' => 30, 'notnull' => 1, 'visible' => 1),
		'qty' => array('type' => 'real', 'label' => 'Qty', 'enabled' => 1, 'position' => 40, 'notnull' => 1, 'visible' => 1),
		'tva_tx' => array('type' => 'double(7,4)', 'label' => 'VATRate', 'enabled' => 1, 'position' => 50, 'notnull' => -1, 'visible' => 1),
		'pu_ht' => array('type' => 'double(24,8)', 'label' => 'PriceUHT', 'enabled' => 1, 'position' => 60, 'notnull' => -1, 'visible' => 1),
		'pu_ttc' => array('type' => 'double(24,8)', 'label' => 'PriceUTTC', 'enabled' => 1, 'position' => 70, 'notnull' => -1, 'visible' => 1),
		'subprice' => array('type' => 'double(24,8)', 'label' => 'PriceUHT', 'enabled' => 1, 'position' => 80, 'notnull' => 1, 'visible' => 0),
		'total_ht' => array('type' => 'double(24,8)', 'label' => 'TotalHT', 'enabled' => 1, 'position' => 90, 'notnull' => 1, 'visible' => 1),
		'total_tva' => array('type' => 'double(24,8)', 'label' => 'TotalVAT', 'enabled' => 1, 'position' => 100, 'notnull' => 1, 'visible' => 1),
		'total_ttc' => array('type' => 'double(24,8)', 'label' => 'TotalTTC', 'enabled' => 1, 'position' => 110, 'notnull' => 1, 'visible' => 1),
	);
	
	public $rowid;
	public $fk_fraispro_receipt;
	public $fk_product;
	public $ref;
	public $label;
	public $fk_c_type_fees;
	public $description;

	/**
	 * @var string Comment of the line. Without it, the core gives an empty array, written as 'Array' in the database
	 */
	public $comments = '';
	public $qty;
	public $pu_ht;
	public $pu_ttc;
	public $subprice;
	public $subprice_ttc;
	public $tva_tx;
	public $total_ht;
	public $total_tva;
	public $total_ttc;
	
	public function __construct(DoliDB $db)
	{
		$this->db = $db;
	}
	
	public function fetch($id)
	{
		$sql = "SELECT * FROM ".MAIN_DB_PREFIX.$this->table_element." WHERE rowid = ".(int) $id;
		$resql = $this->db->query($sql);
		if ($resql) {
			$obj = $this->db->fetch_object($resql);
			if ($obj) {
				foreach ($obj as $key => $val) {
					$this->$key = $val;
				}
				return 1;
			}
		}
		return -1;
	}
	
	public function insert($user = null)
	{
		// Basic insert for now
		$sql = "INSERT INTO ".MAIN_DB_PREFIX.$this->table_element." (fk_fraispro_receipt, fk_c_type_fees, comments, date, qty, pu_ht, pu_ttc, subprice, tva_tx, total_ht, total_tva, total_ttc)";
		$sql .= " VALUES (".(int)$this->fk_fraispro_receipt.", ".(int)$this->fk_c_type_fees.", '".$this->db->escape($this->comments)."', ".($this->date ? "'".$this->db->idate($this->date)."'" : "NULL").", ".(float)$this->qty.", ".(float)$this->pu_ht.", ".(float)$this->pu_ttc.", ".(float)$this->subprice.", ".(float)$this->tva_tx.", ".(float)$this->total_ht.", ".(float)$this->total_tva.", ".(float)$this->total_ttc.")";
		
		dol_syslog(get_class($this)."::insert sql=".$sql, LOG_DEBUG);
		$resql = $this->db->query($sql);
		if ($resql) {
			$this->rowid = $this->db->last_insert_id(MAIN_DB_PREFIX.$this->table_element);
			return $this->rowid;
		}
		$this->error = $this->db->lasterror();
		return -1;
	}
	
	public function delete($user = null)
	{
		$sql = "DELETE FROM ".MAIN_DB_PREFIX.$this->table_element." WHERE rowid = ".(int)$this->rowid;
		if ($this->db->query($sql)) return 1;
		return -1;
	}
}
