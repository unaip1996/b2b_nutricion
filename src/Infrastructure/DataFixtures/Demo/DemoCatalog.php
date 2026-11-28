<?php

declare(strict_types=1);

namespace App\Infrastructure\DataFixtures\Demo;

/**
 * Catálogo 100 % SINTÉTICO para el seed de demostración.
 * Ningún dato corresponde a personas, guías o fuentes reales.
 */
final class DemoCatalog
{
    /** Fecha ancla fija: garantiza datos deterministas entre ejecuciones. */
    public const ANCHOR_DATE = '2026-11-01';

    public const DEMO_PASSWORD_ADMIN = 'DemoAdmin#2026';
    public const DEMO_PASSWORD_NUTRITIONIST = 'DemoNutri#2026';

    public const USERS = [
        ['email' => 'admin.demo@demo.invalid', 'roles' => ['ROLE_ADMIN'], 'password' => self::DEMO_PASSWORD_ADMIN],
        ['email' => 'nutricionista1.demo@demo.invalid', 'roles' => ['ROLE_NUTRITIONIST'], 'password' => self::DEMO_PASSWORD_NUTRITIONIST],
        ['email' => 'nutricionista2.demo@demo.invalid', 'roles' => ['ROLE_NUTRITIONIST'], 'password' => self::DEMO_PASSWORD_NUTRITIONIST],
    ];

    // Flags de restricción de los alimentos.
    public const GLUTEN = 'gluten';
    public const LACTOSE = 'lactose';
    public const NUTS = 'nuts';
    public const ANIMAL = 'animal';
    public const SUGAR = 'sugar';

    // Roles culinarios.
    public const CARB = 'carb';
    public const BREAKFAST_CARB = 'breakfast_carb';
    public const PROTEIN = 'protein';
    public const VEG = 'veg';
    public const FRUIT = 'fruit';
    public const DAIRY = 'dairy';
    public const FAT_MAIN = 'fat_main';
    public const FAT_SNACK = 'fat_snack';

    /**
     * Alimentos: [nombre, unidad, kcal/100, proteínas, carbohidratos, grasas, categoría, rol, flags].
     * Los macros son por 100 g/ml y mantienen kcal ≈ 4P + 4C + 9G (±8 %).
     *
     * @var list<array{0:string,1:string,2:int,3:float,4:float,5:float,6:string,7:string,8:list<string>}>
     */
    public const FOODS = [
        // Hidratos de carbono
        ['Arroz integral cocido', 'g', 122, 2.7, 25.6, 1.0, 'Demo - Cereales', self::CARB, []],
        ['Quinoa cocida', 'g', 120, 4.4, 21.3, 1.9, 'Demo - Cereales', self::CARB, []],
        ['Patata cocida', 'g', 89, 1.9, 20.0, 0.1, 'Demo - Tubérculos', self::CARB, [self::SUGAR]],
        ['Pasta integral cocida', 'g', 126, 5.0, 24.0, 1.1, 'Demo - Cereales', self::CARB, [self::GLUTEN]],
        ['Pasta sin gluten cocida', 'g', 125, 3.0, 27.0, 0.6, 'Demo - Cereales', self::CARB, []],
        // Hidratos de desayuno
        ['Copos de avena', 'g', 360, 13.0, 60.0, 7.0, 'Demo - Cereales', self::BREAKFAST_CARB, [self::GLUTEN]],
        ['Pan integral de trigo', 'g', 245, 10.0, 43.0, 3.5, 'Demo - Panes', self::BREAKFAST_CARB, [self::GLUTEN]],
        ['Pan sin gluten', 'g', 235, 3.0, 48.0, 3.0, 'Demo - Panes', self::BREAKFAST_CARB, []],
        ['Tortitas de arroz', 'g', 385, 8.0, 81.0, 3.0, 'Demo - Cereales', self::BREAKFAST_CARB, []],
        // Proteínas
        ['Pechuga de pollo a la plancha', 'g', 158, 31.0, 0.0, 3.6, 'Demo - Carnes', self::PROTEIN, [self::ANIMAL]],
        ['Pechuga de pavo', 'g', 130, 29.0, 0.0, 1.5, 'Demo - Carnes', self::PROTEIN, [self::ANIMAL]],
        ['Merluza al horno', 'g', 88, 18.0, 0.0, 1.5, 'Demo - Pescados', self::PROTEIN, [self::ANIMAL]],
        ['Salmón al horno', 'g', 205, 22.0, 0.0, 13.0, 'Demo - Pescados', self::PROTEIN, [self::ANIMAL]],
        ['Huevo cocido', 'g', 155, 13.0, 1.1, 11.0, 'Demo - Huevos', self::PROTEIN, [self::ANIMAL]],
        ['Ternera magra', 'g', 149, 26.0, 0.0, 5.0, 'Demo - Carnes', self::PROTEIN, [self::ANIMAL]],
        ['Tofu firme', 'g', 122, 13.0, 2.0, 7.0, 'Demo - Proteína vegetal', self::PROTEIN, []],
        ['Tempeh', 'g', 190, 19.0, 8.0, 9.0, 'Demo - Proteína vegetal', self::PROTEIN, []],
        ['Lentejas cocidas', 'g', 118, 9.0, 20.0, 0.4, 'Demo - Legumbres', self::PROTEIN, []],
        ['Garbanzos cocidos', 'g', 165, 8.9, 27.0, 2.6, 'Demo - Legumbres', self::PROTEIN, []],
        // Verduras
        ['Brócoli cocido', 'g', 40, 2.4, 6.6, 0.4, 'Demo - Verduras', self::VEG, []],
        ['Espinacas cocidas', 'g', 29, 2.9, 3.6, 0.3, 'Demo - Verduras', self::VEG, []],
        ['Calabacín a la plancha', 'g', 21, 1.5, 3.0, 0.3, 'Demo - Verduras', self::VEG, []],
        ['Ensalada mixta', 'g', 19, 1.2, 3.0, 0.2, 'Demo - Verduras', self::VEG, []],
        ['Tomate', 'g', 19, 0.9, 3.5, 0.2, 'Demo - Verduras', self::VEG, []],
        ['Pimiento asado', 'g', 31, 1.0, 6.0, 0.3, 'Demo - Verduras', self::VEG, []],
        ['Zanahoria cocida', 'g', 37, 0.8, 8.0, 0.2, 'Demo - Verduras', self::VEG, []],
        // Frutas
        ['Manzana', 'g', 53, 0.3, 12.5, 0.2, 'Demo - Frutas', self::FRUIT, []],
        ['Naranja', 'g', 48, 0.9, 10.8, 0.1, 'Demo - Frutas', self::FRUIT, []],
        ['Plátano', 'g', 88, 1.1, 20.0, 0.3, 'Demo - Frutas', self::FRUIT, [self::SUGAR]],
        ['Fresas', 'g', 34, 0.7, 7.0, 0.3, 'Demo - Frutas', self::FRUIT, []],
        ['Pera', 'g', 57, 0.4, 13.5, 0.1, 'Demo - Frutas', self::FRUIT, []],
        ['Kiwi', 'g', 61, 1.1, 13.0, 0.5, 'Demo - Frutas', self::FRUIT, []],
        // Lácteos y alternativas
        ['Yogur natural', 'g', 62, 3.5, 4.7, 3.3, 'Demo - Lácteos', self::DAIRY, [self::LACTOSE, self::ANIMAL]],
        ['Queso fresco batido 0 %', 'g', 50, 8.0, 4.0, 0.2, 'Demo - Lácteos', self::DAIRY, [self::LACTOSE, self::ANIMAL]],
        ['Leche semidesnatada', 'ml', 47, 3.4, 4.8, 1.6, 'Demo - Lácteos', self::DAIRY, [self::LACTOSE, self::ANIMAL]],
        ['Bebida de soja sin azúcar', 'ml', 32, 3.3, 0.5, 1.8, 'Demo - Alternativas vegetales', self::DAIRY, []],
        ['Yogur de soja natural', 'g', 47, 4.0, 2.5, 2.3, 'Demo - Alternativas vegetales', self::DAIRY, []],
        // Grasas
        ['Aceite de oliva virgen extra', 'ml', 882, 0.0, 0.0, 98.0, 'Demo - Grasas', self::FAT_MAIN, []],
        ['Aguacate', 'g', 160, 2.0, 8.5, 13.0, 'Demo - Grasas', self::FAT_MAIN, []],
        ['Almendras crudas', 'g', 575, 21.0, 9.0, 50.0, 'Demo - Frutos secos', self::FAT_SNACK, [self::NUTS]],
        ['Nueces', 'g', 670, 15.0, 7.0, 65.0, 'Demo - Frutos secos', self::FAT_SNACK, [self::NUTS]],
        ['Semillas de girasol', 'g', 560, 21.0, 11.0, 48.0, 'Demo - Semillas', self::FAT_SNACK, []],
        ['Hummus', 'g', 165, 7.5, 12.0, 9.5, 'Demo - Legumbres', self::FAT_SNACK, []],
    ];

    /**
     * Pacientes: nutricionista (0/1), restricciones de dieta (flags), alérgenos, etc.
     * 'plan' = objetivo kcal del plan de 7 días creado sin IA (fixtures), o null.
     * 'ai'   = objetivo kcal para generar el plan con OpenAI (app:seed:diets); el resto queda libre para la demo.
     * Altura en cm, peso en kg (inicio → fin) a lo largo de $months meses.
     *
     * @var list<array<string,mixed>>
     */
    public const PATIENTS = [
        ['code' => '001', 'nutri' => 0, 'gender' => 'Mujer', 'age' => 34, 'height' => 165, 'w0' => 63.0, 'w1' => 62.0, 'n' => 4, 'months' => 6,
            'pathologies' => 'Enfermedad celíaca', 'allergies' => ['Gluten'], 'restrict' => [self::GLUTEN], 'goal' => 'Mantenimiento', 'plan' => 1800,
            'notes' => '[DEMO] Dieta estricta sin gluten. Evitar contaminación cruzada.'],
        ['code' => '002', 'nutri' => 0, 'gender' => 'Hombre', 'age' => 45, 'height' => 178, 'w0' => 80.0, 'w1' => 77.5, 'n' => 3, 'months' => 4,
            'pathologies' => 'Enfermedad celíaca; intolerancia a la lactosa', 'allergies' => ['Gluten', 'Lactosa'], 'restrict' => [self::GLUTEN, self::LACTOSE], 'goal' => 'Mantenimiento', 'plan' => null, 'ai' => 2000,
            'notes' => '[DEMO] Celiaquía con intolerancia secundaria a la lactosa.'],
        ['code' => '003', 'nutri' => 0, 'gender' => 'Hombre', 'age' => 58, 'height' => 172, 'w0' => 98.0, 'w1' => 91.5, 'n' => 6, 'months' => 7,
            'pathologies' => 'Diabetes mellitus tipo 2; obesidad', 'allergies' => [], 'restrict' => [self::SUGAR], 'goal' => 'Pérdida de peso', 'plan' => 1900,
            'notes' => '[DEMO] Control glucémico; limitar alimentos de alto índice glucémico.'],
        ['code' => '004', 'nutri' => 1, 'gender' => 'Mujer', 'age' => 62, 'height' => 160, 'w0' => 76.0, 'w1' => 73.0, 'n' => 5, 'months' => 6,
            'pathologies' => 'Diabetes mellitus tipo 2', 'allergies' => [], 'restrict' => [self::SUGAR], 'goal' => 'Control glucémico', 'plan' => null, 'ai' => 1600,
            'notes' => '[DEMO] Seguimiento trimestral.'],
        ['code' => '005', 'nutri' => 1, 'gender' => 'Hombre', 'age' => 29, 'height' => 181, 'w0' => 72.0, 'w1' => 74.5, 'n' => 5, 'months' => 5,
            'pathologies' => 'Dieta vegana', 'allergies' => [], 'restrict' => [self::ANIMAL, self::LACTOSE], 'goal' => 'Ganancia muscular', 'plan' => 2300,
            'notes' => '[DEMO] Dieta vegana; vigilar aporte de B12, hierro y proteína.'],
        ['code' => '006', 'nutri' => 1, 'gender' => 'Mujer', 'age' => 24, 'height' => 168, 'w0' => 47.0, 'w1' => 50.0, 'n' => 6, 'months' => 6,
            'pathologies' => 'Dieta vegana; bajo peso', 'allergies' => [], 'restrict' => [self::ANIMAL, self::LACTOSE], 'goal' => 'Ganancia de peso', 'plan' => null,
            'notes' => '[DEMO] Bajo peso con ingesta energética insuficiente.'],
        ['code' => '007', 'nutri' => 0, 'gender' => 'Mujer', 'age' => 31, 'height' => 170, 'w0' => 66.0, 'w1' => 64.0, 'n' => 4, 'months' => 5,
            'pathologies' => 'Alergia a frutos secos', 'allergies' => ['Frutos secos'], 'restrict' => [self::NUTS], 'goal' => 'Pérdida de peso', 'plan' => 1900,
            'notes' => '[DEMO] Alergia a frutos secos; evitar trazas.'],
        ['code' => '008', 'nutri' => 0, 'gender' => 'Hombre', 'age' => 40, 'height' => 175, 'w0' => 78.0, 'w1' => 78.0, 'n' => 3, 'months' => 3,
            'pathologies' => 'Alergia a frutos secos; intolerancia a la lactosa', 'allergies' => ['Frutos secos', 'Lactosa'], 'restrict' => [self::NUTS, self::LACTOSE], 'goal' => 'Mantenimiento', 'plan' => null,
            'notes' => '[DEMO] Doble restricción alimentaria.'],
        ['code' => '009', 'nutri' => 1, 'gender' => 'Mujer', 'age' => 37, 'height' => 164, 'w0' => 61.0, 'w1' => 60.5, 'n' => 3, 'months' => 4,
            'pathologies' => 'Intolerancia a la lactosa', 'allergies' => ['Lactosa'], 'restrict' => [self::LACTOSE], 'goal' => 'Mantenimiento', 'plan' => null, 'ai' => 1800,
            'notes' => '[DEMO] Intolerancia a la lactosa confirmada.'],
        ['code' => '010', 'nutri' => 1, 'gender' => 'Hombre', 'age' => 52, 'height' => 180, 'w0' => 85.0, 'w1' => 83.0, 'n' => 4, 'months' => 6,
            'pathologies' => 'Intolerancia a la lactosa', 'allergies' => ['Lactosa'], 'restrict' => [self::LACTOSE], 'goal' => 'Pérdida de peso', 'plan' => null,
            'notes' => '[DEMO] Sobrepeso leve.'],
        ['code' => '011', 'nutri' => 0, 'gender' => 'Hombre', 'age' => 61, 'height' => 174, 'w0' => 88.0, 'w1' => 84.0, 'n' => 5, 'months' => 6,
            'pathologies' => 'Hipertensión arterial', 'allergies' => [], 'restrict' => [], 'goal' => 'Reducción de sodio y peso', 'plan' => null, 'ai' => 1900,
            'notes' => '[DEMO] Dieta hiposódica recomendada.'],
        ['code' => '012', 'nutri' => 1, 'gender' => 'Mujer', 'age' => 55, 'height' => 158, 'w0' => 92.0, 'w1' => 86.5, 'n' => 6, 'months' => 8,
            'pathologies' => 'Hipertensión arterial; obesidad', 'allergies' => [], 'restrict' => [], 'goal' => 'Pérdida de peso', 'plan' => null, 'ai' => 1600,
            'notes' => '[DEMO] Obesidad grado I con hipertensión.'],
        ['code' => '013', 'nutri' => 0, 'gender' => 'Hombre', 'age' => 43, 'height' => 176, 'w0' => 112.0, 'w1' => 104.0, 'n' => 6, 'months' => 7,
            'pathologies' => 'Obesidad', 'allergies' => [], 'restrict' => [], 'goal' => 'Pérdida de peso', 'plan' => null,
            'notes' => '[DEMO] Obesidad grado II.'],
        ['code' => '014', 'nutri' => 1, 'gender' => 'Mujer', 'age' => 38, 'height' => 166, 'w0' => 95.0, 'w1' => 89.0, 'n' => 5, 'months' => 6,
            'pathologies' => 'Obesidad', 'allergies' => [], 'restrict' => [], 'goal' => 'Pérdida de peso', 'plan' => null, 'ai' => 1700,
            'notes' => '[DEMO] Obesidad grado I.'],
        ['code' => '015', 'nutri' => 0, 'gender' => 'Mujer', 'age' => 27, 'height' => 172, 'w0' => 49.0, 'w1' => 52.5, 'n' => 5, 'months' => 5,
            'pathologies' => 'Bajo peso', 'allergies' => [], 'restrict' => [], 'goal' => 'Ganancia de peso', 'plan' => null,
            'notes' => '[DEMO] IMC inferior a 18,5 al inicio del seguimiento.'],
    ];

    /**
     * Textos cortos SINTÉTICOS para la base de conocimiento RAG (no copian guías ni papers).
     *
     * @var list<array{title:string,text:string}>
     */
    public const KNOWLEDGE = [
        ['title' => 'Dieta sin gluten', 'text' => '[DEMO] Texto sintético de demostración. En la enfermedad celíaca se excluyen trigo, cebada y centeno. Los cereales como arroz, maíz y quinoa son alternativas válidas. Conviene revisar el etiquetado y evitar la contaminación cruzada en la cocina.'],
        ['title' => 'Intolerancia a la lactosa', 'text' => '[DEMO] Texto sintético de demostración. Las personas con intolerancia a la lactosa pueden sustituir la leche por bebidas vegetales enriquecidas. Algunos quesos curados y yogures toleran mejor su contenido en lactosa, según cada caso.'],
        ['title' => 'Diabetes tipo 2', 'text' => '[DEMO] Texto sintético de demostración. En la diabetes tipo 2 se prioriza el reparto de hidratos de carbono a lo largo del día y los alimentos de bajo índice glucémico, como legumbres, verduras y cereales integrales.'],
        ['title' => 'Hipertensión arterial', 'text' => '[DEMO] Texto sintético de demostración. Reducir la sal añadida y los alimentos procesados ayuda a controlar la tensión arterial. Se recomienda aumentar frutas, verduras y legumbres.'],
        ['title' => 'Alergia a frutos secos', 'text' => '[DEMO] Texto sintético de demostración. En la alergia a frutos secos se evitan almendras, nueces y derivados. Las semillas de girasol o calabaza pueden ser una alternativa, verificando siempre las trazas en el etiquetado.'],
        ['title' => 'Alimentación vegana', 'text' => '[DEMO] Texto sintético de demostración. Una dieta vegana planificada combina legumbres, cereales, tofu y frutos secos para cubrir la proteína. Se valora la suplementación de vitamina B12 bajo supervisión profesional.'],
        ['title' => 'Control del sobrepeso y la obesidad', 'text' => '[DEMO] Texto sintético de demostración. Un déficit energético moderado y sostenido, junto con actividad física, favorece una pérdida de peso gradual. Se evitan las dietas restrictivas extremas.'],
        ['title' => 'Bajo peso', 'text' => '[DEMO] Texto sintético de demostración. Ante el bajo peso se aumenta la densidad energética con grasas saludables, legumbres, cereales y snacks entre horas, con seguimiento periódico de las mediciones.'],
    ];

    /**
     * Palabras clave para verificar a posteriori los planes generados por IA (revisión de seguridad).
     * Se ignora el alimento si contiene alguna de las expresiones de exclusión.
     *
     * @var array<string,array{forbidden:list<string>,except:list<string>}>
     */
    public const FORBIDDEN_KEYWORDS = [
        self::GLUTEN => ['forbidden' => ['trigo', 'avena', 'cebada', 'centeno', 'cuscús', 'cuscus', 'pan ', 'pan,', 'pasta', 'galleta', 'seitán', 'harina'], 'except' => ['sin gluten']],
        self::LACTOSE => ['forbidden' => ['leche', 'yogur', 'yogurt', 'queso', 'nata', 'mantequilla', 'requesón', 'kéfir'], 'except' => ['sin lactosa', 'soja', 'vegetal', 'de arroz', 'de avena', 'de almendra', 'de coco']],
        self::NUTS => ['forbidden' => ['almendra', 'nuez', 'nueces', 'avellana', 'pistacho', 'anacardo', 'cacahuete', 'frutos secos'], 'except' => []],
        self::ANIMAL => ['forbidden' => ['pollo', 'pavo', 'ternera', 'cerdo', 'jamón', 'merluza', 'salmón', 'atún', 'huevo', 'leche', 'yogur', 'queso'], 'except' => ['soja', 'vegetal']],
    ];

    /** @return array<string,array{0:string,1:string,2:int,3:float,4:float,5:float,6:string,7:string,8:list<string>}> */
    public static function foodsByName(): array
    {
        $map = [];
        foreach (self::FOODS as $food) {
            $map[$food[0]] = $food;
        }

        return $map;
    }
}
