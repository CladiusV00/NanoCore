<?php

namespace App\Http\Interfaces;

interface IValidator
    {
        public function passes($value):bool;
        public function message($attribute):string;

    }