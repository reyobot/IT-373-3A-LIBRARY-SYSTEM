<?php

namespace Database\Seeders;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Database\Seeder;

class BookSeeder extends Seeder
{
    public function run(): void
    {
        $books = [
            [
                'title' => 'Noli Me Tangere',
                'author' => 'José Rizal',
                'year' => 1887,
                'category' => 'Literature',
                'isbn' => null,
                'description' => 'A young Filipino returns from Europe and encounters the injustices of colonial society. The novel uses his experiences to examine power, education, and reform.',
            ],
            [
                'title' => 'El Filibusterismo',
                'author' => 'José Rizal',
                'year' => 1891,
                'category' => 'Literature',
                'isbn' => null,
                'description' => 'Years after the events of Noli Me Tangere, a mysterious jeweler pursues a dangerous plan against the colonial government. The story weighs the costs of revenge and political change.',
            ],
            [
                'title' => 'Florante at Laura',
                'author' => 'Francisco Balagtas',
                'year' => 1838,
                'category' => 'Literature',
                'isbn' => null,
                'description' => 'This Tagalog metrical romance follows Florante through betrayal, captivity, and conflict in the imagined kingdom of Albania. Its adventures also explore loyalty and justice.',
            ],
            [
                'title' => 'Mga Ibong Mandaragit',
                'author' => 'Amado V. Hernandez',
                'year' => 1969,
                'category' => 'Literature',
                'isbn' => null,
                'description' => 'A postwar Filipino novel connects personal ambition with the struggles of ordinary people. Its characters confront the persistence of exploitation after independence.',
            ],
            [
                'title' => "Dekada '70",
                'author' => 'Lualhati Bautista',
                'year' => 1983,
                'category' => 'Literature',
                'isbn' => null,
                'description' => 'A mother narrates how political unrest reshapes her family during the 1970s. The novel looks at civic responsibility, family roles, and the search for a public voice.',
            ],
            [
                'title' => 'Dogeaters',
                'author' => 'Jessica Hagedorn',
                'year' => 1990,
                'category' => 'Fiction',
                'isbn' => null,
                'description' => 'In a richly layered portrait of Manila, intersecting characters move through fame, politics, and social upheaval. The novel shifts voices and styles to reflect a society in motion.',
            ],
            [
                'title' => 'Smaller and Smaller Circles',
                'author' => 'F. H. Batacan',
                'year' => 2002,
                'category' => 'Fiction',
                'isbn' => null,
                'description' => 'Two Jesuit priests investigate a series of killings in Manila. Their search follows evidence through institutions and communities that are often overlooked.',
            ],
            [
                'title' => 'Ilustrado',
                'author' => 'Miguel Syjuco',
                'year' => 2010,
                'category' => 'Fiction',
                'isbn' => null,
                'description' => 'A writer retraces the life of his celebrated mentor after a death in New York. The investigation moves between countries and blends satire, history, and literary puzzles.',
            ],
            [
                'title' => 'State of War',
                'author' => 'Ninotchka Rosca',
                'year' => 1988,
                'category' => 'Fiction',
                'isbn' => null,
                'description' => 'During a crowded festival, several characters carry memories shaped by political violence and family history. Their stories reveal how private lives echo national conflict.',
            ],
            [
                'title' => 'Bata, Bata... Pa\'no Ka Ginawa?',
                'author' => 'Lualhati Bautista',
                'year' => 1984,
                'category' => 'Fiction',
                'isbn' => null,
                'description' => 'A working mother navigates parenting, relationships, and expectations placed on women. The novel follows her effort to define family and independence on her own terms.',
            ],
            [
                'title' => 'Under Three Flags',
                'author' => 'Benedict Anderson',
                'year' => 2005,
                'category' => 'History',
                'isbn' => '9781844670901',
                'description' => 'This study connects Philippine nationalist writing with wider nineteenth-century movements across Europe and Asia. It traces how ideas, people, and print crossed imperial borders.',
            ],
            [
                'title' => 'Pasyon and Revolution',
                'author' => 'Reynaldo C. Ileto',
                'year' => 1979,
                'category' => 'History',
                'isbn' => null,
                'description' => 'Ileto interprets popular religious narratives as a key to understanding Philippine revolutionary movements. The study considers how shared stories shaped political action.',
            ],
            [
                'title' => 'The Philippines: A Past Revisited',
                'author' => 'Renato Constantino',
                'year' => 1975,
                'category' => 'History',
                'isbn' => null,
                'description' => 'Constantino retells Philippine history with attention to colonial rule, resistance, and social change. The book invites readers to question whose experiences are centered in national histories.',
            ],
            [
                'title' => 'Culture and History',
                'author' => 'Nick Joaquin',
                'year' => 1988,
                'category' => 'History',
                'isbn' => null,
                'description' => 'These essays examine Filipino identity through language, custom, and the layered past of the islands. Joaquin connects cultural details with larger historical debates.',
            ],
            [
                'title' => 'Rizal: Philippine Nationalist and Martyr',
                'author' => 'Austin Coates',
                'year' => 1968,
                'category' => 'History',
                'isbn' => null,
                'description' => 'Coates recounts José Rizal’s life, writing, and political environment. The biography follows the experiences that contributed to Rizal’s lasting place in Philippine history.',
            ],
            [
                'title' => 'A Guide to the Birds of the Philippines',
                'author' => 'Robert S. Kennedy, Pedro C. Gonzales, Edward C. Dickinson, Hector Miranda, and Timothy H. Fisher',
                'year' => 2000,
                'category' => 'Science',
                'isbn' => '9780198546689',
                'description' => 'This field reference documents the identification and distribution of bird species found across the Philippine islands. It helps readers compare species while learning about the country’s varied habitats.',
            ],
            [
                'title' => 'Medicinal Plants of the Philippines',
                'author' => 'Eduardo A. Quisumbing',
                'year' => 1951,
                'category' => 'Science',
                'isbn' => null,
                'description' => 'Quisumbing records plants used in Philippine traditional medicine and describes their botanical characteristics. The work is a historical reference on local plant knowledge.',
            ],
            [
                'title' => 'The Mammals of Luzon Island',
                'author' => 'Lawrence R. Heaney, Danilo S. Balete, and Eric A. Rickart',
                'year' => 2016,
                'category' => 'Science',
                'isbn' => '9781421418377',
                'description' => 'This survey presents the diversity and distribution of mammals on Luzon. It draws on field research to show how geography and habitat shape the island’s wildlife.',
            ],
            [
                'title' => 'Atlas of Philippine Coral Reefs',
                'author' => 'Porfirio M. Alino',
                'year' => 2002,
                'category' => 'Science',
                'isbn' => '9789711202507',
                'description' => 'The atlas maps reef locations and summarizes their ecological condition around the Philippines. Its regional view supports study of marine habitats and their conservation.',
            ],
            [
                'title' => 'A Field Guide on Philippine Coral Reef Fishes',
                'author' => 'Raul G. Roldan',
                'year' => 2004,
                'category' => 'Science',
                'isbn' => '9789717040134',
                'description' => 'This guide introduces fish species found in Philippine coral reef environments. It offers a practical starting point for observing reef biodiversity.',
            ],
            [
                'title' => 'PHP and MySQL Web Development',
                'author' => 'Luke Welling and Laura Thomson',
                'year' => 2003,
                'category' => 'Technology',
                'isbn' => '9780672329166',
                'description' => 'The book demonstrates how PHP applications can work with MySQL databases to serve dynamic pages. Its examples cover common building blocks of database-backed websites.',
            ],
            [
                'title' => 'Database System Concepts',
                'author' => 'Abraham Silberschatz, Henry F. Korth, and S. Sudarshan',
                'year' => 1997,
                'category' => 'Technology',
                'isbn' => '9780072283631',
                'description' => 'This textbook introduces relational databases, query languages, and the systems that manage stored information. It connects data models with practical database operations.',
            ],
            [
                'title' => 'Computer Networking: A Top-Down Approach Featuring the Internet',
                'author' => 'James F. Kurose and Keith W. Ross',
                'year' => 2000,
                'category' => 'Technology',
                'isbn' => '9780135415504',
                'description' => 'The authors explain networking concepts by starting with applications and tracing the layers beneath them. The book covers protocols, transport, routing, and the Internet.',
            ],
            [
                'title' => 'Systems Analysis and Design',
                'author' => 'Kenneth E. Kendall and Julie E. Kendall',
                'year' => 1988,
                'category' => 'Technology',
                'isbn' => '9780136089162',
                'description' => 'This textbook introduces methods for understanding business needs and designing information systems. It follows the analysis process from requirements gathering through implementation planning.',
            ],
            [
                'title' => 'The C Programming Language',
                'author' => 'Brian W. Kernighan and Dennis M. Ritchie',
                'year' => 1978,
                'category' => 'Technology',
                'isbn' => '9780131103627',
                'description' => 'Kernighan and Ritchie present the C language through concise explanations and programming examples. The book introduces core language features and structured problem solving.',
            ],
            [
                'title' => 'Calculus: Early Transcendentals',
                'author' => 'James Stewart',
                'year' => 1991,
                'category' => 'Mathematics',
                'isbn' => '9781285741550',
                'description' => 'Stewart develops differential and integral calculus through worked examples and applications. The text builds from limits to techniques used to model change.',
            ],
            [
                'title' => 'College Algebra',
                'author' => 'Robert Blitzer',
                'year' => 1998,
                'category' => 'Mathematics',
                'isbn' => '9780130878281',
                'description' => 'This algebra text develops functions, equations, and problem-solving methods for college-level study. Its examples connect symbolic techniques with applied questions.',
            ],
            [
                'title' => 'Elementary Statistics',
                'author' => 'Mario F. Triola',
                'year' => 1980,
                'category' => 'Mathematics',
                'isbn' => '9780201478112',
                'description' => 'Triola introduces descriptive statistics, probability, and inference with examples based on real data. The material supports interpreting evidence and evaluating statistical claims.',
            ],
            [
                'title' => 'Geometry',
                'author' => 'Ray C. Jurgensen',
                'year' => 1992,
                'category' => 'Mathematics',
                'isbn' => '9780395585412',
                'description' => 'This geometry textbook develops deductive reasoning alongside the study of shapes and spatial relationships. It covers foundational theorems, constructions, and measurement.',
            ],
            [
                'title' => 'Algebra and Trigonometry',
                'author' => 'Robert Blitzer',
                'year' => 2001,
                'category' => 'Mathematics',
                'isbn' => '9780132215749',
                'description' => 'The book combines algebraic methods with trigonometric functions and identities. Its topics prepare students for further work in precalculus and calculus.',
            ],
        ];

        foreach ($books as $index => $bookData) {
            $category = Category::where('name', $bookData['category'])->firstOrFail();
            $existing = Book::where('title', $bookData['title'])
                ->where('author', $bookData['author'])
                ->first();

            $hasHistory = $existing && ($existing->loans()->exists() || $existing->reservations()->exists());
            $copies = $hasHistory ? $existing->copies : random_int(1, 5);
            $available = $hasHistory ? $existing->available_copies : $copies;

            if ($hasHistory) {
                $activeLoans = $existing->loans()->whereNull('returned_at')->count();
                $copies = max($copies, $activeLoans + $available);
            }

            Book::updateOrCreate(
                ['title' => $bookData['title'], 'author' => $bookData['author']],
                [
                    'year' => $bookData['year'],
                    'category_id' => $category->id,
                    'isbn' => $bookData['isbn'],
                    'copies' => $copies,
                    'available_copies' => $available,
                    'description' => $bookData['description'],
                    'shelf_location' => strtoupper(substr($bookData['category'], 0, 3)).'-'.str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                    'cover' => $bookData['isbn']
                        ? "https://covers.openlibrary.org/b/isbn/{$bookData['isbn']}-M.jpg?default=false"
                        : null,
                ]
            );
        }
    }
}
