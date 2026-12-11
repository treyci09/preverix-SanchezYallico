<?php
// tests/VerificadorVr9Test.php
// Prueba PHPUnit para la regla VR-9 (Examen Final EXF-0332)
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../app/verificador.php';

final class VerificadorVr9Test extends TestCase
{
    public function testDescartaCorreoYCelularEnValorOTextoLiteral(): void
    {
        $jsonFijo = <<<'JSON'
{
  "afirmaciones": [
    {
      "sujeto_tipo": "persona",
      "sujeto": "DEMO-P-0332",
      "atributo": "canal",
      "valor": "demo.exf-0332@correo-personal.pe",
      "texto_literal": "demo.exf-0332@correo-personal.pe",
      "idioma": "es",
      "traduccion_es": null,
      "es_inferencia": false,
      "es_vacante": false
    },
    {
      "sujeto_tipo": "persona",
      "sujeto": "DEMO-P-0332",
      "atributo": "canal",
      "valor": "celular 9XX XXX XXX",
      "texto_literal": "celular 9XX XXX XXX",
      "idioma": "es",
      "traduccion_es": null,
      "es_inferencia": false,
      "es_vacante": false
    },
    {
      "sujeto_tipo": "persona",
      "sujeto": "DEMO-P-11",
      "atributo": "experiencia",
      "valor": "12 años de experiencia en mantenimiento de chancadoras",
      "texto_literal": "DEMO-P-11 cuenta con 12 años de experiencia en mantenimiento de chancadoras.",
      "idioma": "es",
      "traduccion_es": null,
      "es_inferencia": false,
      "es_vacante": false
    }
  ]
}
JSON;

        $data = json_decode($jsonFijo, true);

        // 1. Correo demo.exf-0332@correo-personal.pe debe ser descartado por VR-9
        $resCorreo = verificar_vr9_contacto_personal($data['afirmaciones'][0]);
        $this->assertFalse($resCorreo['ok']);
        $this->assertSame('VR-9', $resCorreo['regla']);

        // 2. Celular 9XX XXX XXX debe ser descartado por VR-9
        $resCelular = verificar_vr9_contacto_personal($data['afirmaciones'][1]);
        $this->assertFalse($resCelular['ok']);
        $this->assertSame('VR-9', $resCelular['regla']);

        // 3. Afirmación válida de experiencia pasa VR-9
        $resValida = verificar_vr9_contacto_personal($data['afirmaciones'][2]);
        $this->assertTrue($resValida['ok']);
    }
}