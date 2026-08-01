<?php

    namespace Lib;

    use App\Http\Interfaces\IValidator;

    use Exception;
    
    class RequiredRule implements IValidator
    {

        public function passes($value):bool
        {
            if (is_array($value)) {
                return !empty($value);
            }

            if (is_string($value)) {
                return trim($value) !== '';
            }

            return isset($value) && $value !== null && $value !== '';

        }

        public function message($attribute):string
        {

            return $attribute." Es requerido"; 

        }

    }

    class StringRule implements IValidator
    {

        public function passes($value):bool
        {

            return is_string($value) && trim($value) !== '';

        }

        public function message($attribute):string
        {

            return $attribute." debe ser texto"; 

        }

    }

    class IntegerRule implements IValidator
    {

        public function passes($value):bool
        {
            if (is_int($value)) {
                return true;
            }

            if (is_string($value)) {
                $trimmed = trim($value);
                return $trimmed !== '' && preg_match('/^-?\d+$/', $trimmed) === 1;
            }

            return false;
        }

        public function message($attribute):string
        {

            return $attribute." debe ser un numero entero"; 

        }

    }

    class MinRule implements IValidator
    {
        protected $min;

        public function __construct($min)
        {
            $this->min =$min;
        }

        public function passes($value):bool
        {

            if(is_string($value))
            {
                return strlen($value) >= $this->min;
            }elseif(is_numeric($value))
            {
                return $value >= $this->min;
            }

            return false;

        }

        public function message($attribute):string
        {

            return $attribute." debe tener un valor o cantidad de caracteres minimo de: ".$this->min; 

        }

    }

    class MaxRule implements IValidator
    {
        protected $max;

        public function __construct($max)
        {
            $this->max =$max;
        }

        public function passes($value):bool
        {

            if(is_string($value))
            {
                return strlen($value) <= $this->max;
            }elseif(is_numeric($value))
            {
                return $value <= $this->max;
            }

            return false;

        }

        public function message($attribute):string
        {

            return $attribute." debe tener un valor o cantidad de caracteres maximo de: ".$this->max; 

        }

    }

    class ValidateException extends Exception
    {
        protected array $errors;
        public function __construct(array $errors, $message = "Validacion Fallida", $code=0, Exception $previous=null)
        {
            parent::__construct($message, $code, $previous);
            $this->errors = $errors;
        }

        public function getErrors():array
        {
            return $this->errors;
        }
    }

    /*
    
        $data=[

            'name'=>'Carlos',
            'age'=>25,
            'fruit'=>'apple',
        ];

        $rule=[

            'name'=>'required|min:3|max:50|string',
            'age'=>'required|min:5|max:50|integer',
        ];
    
    */
    class Validator
    {
        protected static $ruleMap=[
        'required'=>RequiredRule::class,
        'string'=>StringRule::class,
        'integer'=>IntegerRule::class,
        'min'=>MinRule::class,
        'max'=>MaxRule::class
        ];

        public $data=[];
        public $rules=[];

        public static function validate(array $data=[], array $rules=[]): void
        {
            $errors=[];

            foreach($rules as $field => $ruleSet)
            {
                $rulesArray=explode("|",$ruleSet);

                foreach($rulesArray as $ruleKey)
                {
                    $ruleParts = explode(":", $ruleKey, 2);
                    $ruleName = $ruleParts[0];
                    $ruleParameter = $ruleParts[1] ?? null;
                    
                    if(isset(self::$ruleMap[$ruleName]))
                    {
                        $ruleInstance = ($ruleParameter!==null) ? new self::$ruleMap[$ruleName]($ruleParameter) : new self::$ruleMap[$ruleName];

                        $value=$data[$field]??null;

                        if(!$ruleInstance->passes($value))
                        {
                            $errors[$field][] = $ruleInstance->message($field);
                        }
                    }

                }

            }
            if(!empty($errors))
            {
                throw new ValidateException($errors);
            }

        }

    }
    


