<?php

namespace App\Models;
use CodeIgniter\Model;

class SubjekModel extends Model
{
    protected $table            = 'subjek';
    protected $primaryKey       = 'id_subjek';
    protected $allowedFields    = ['nama_subjek'];
}