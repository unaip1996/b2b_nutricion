<?php

declare(strict_types=1);

namespace App\Tests\DataFixtures;

use App\Domain\Service\EmbeddingGeneratorInterface;
use App\Infrastructure\Command\SeedKnowledgeCommand;
use App\Infrastructure\DataFixtures\Demo\DemoCatalog;
use App\Infrastructure\Entity\ClinicalDocument;
use App\Infrastructure\Entity\DocumentChunk;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;

class SeedKnowledgeCommandTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private object $embedder;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = static::getContainer()->get('doctrine.orm.entity_manager');
        $this->em->getConnection()->beginTransaction();

        $this->embedder = new class implements EmbeddingGeneratorInterface {
            public int $calls = 0;

            public function generateEmbedding(string $text): array
            {
                ++$this->calls;

                return array_fill(0, SeedKnowledgeCommand::EMBEDDING_DIMENSIONS, 0.5);
            }
        };
    }

    protected function tearDown(): void
    {
        $connection = $this->em->getConnection();
        if ($connection->isTransactionActive()) {
            $connection->rollBack();
        }
        $this->em->clear();
        parent::tearDown();
    }

    private function tester(string $env = 'test'): CommandTester
    {
        return new CommandTester(new SeedKnowledgeCommand($this->em, $this->embedder, $env));
    }

    /** @return list<DocumentChunk> */
    private function demoChunks(): array
    {
        return $this->em->createQuery('SELECT c FROM '.DocumentChunk::class.' c JOIN c.clinicalDocument d WHERE d.fileName LIKE :p')
            ->setParameter('p', SeedKnowledgeCommand::FILE_PREFIX.'%')
            ->getResult();
    }

    public function testDefaultRunDoesNotCallOpenAi(): void
    {
        $tester = $this->tester();
        self::assertSame(0, $tester->execute([]));

        self::assertSame(0, $this->embedder->calls);
        $chunks = $this->demoChunks();
        self::assertCount(count(DemoCatalog::KNOWLEDGE), $chunks);
        foreach ($chunks as $chunk) {
            self::assertStringContainsString('[DEMO]', (string) $chunk->getContent());
            self::assertSame('placeholder', $chunk->getMetadata()['embedding_source']);
        }
    }

    public function testRunTwiceIsIdempotent(): void
    {
        $this->tester()->execute([]);
        $this->tester()->execute([]);

        self::assertCount(count(DemoCatalog::KNOWLEDGE), $this->demoChunks());
        $docs = $this->em->getRepository(ClinicalDocument::class)->findAll();
        $demoDocs = array_filter($docs, static fn (ClinicalDocument $d) => str_starts_with((string) $d->getFileName(), SeedKnowledgeCommand::FILE_PREFIX));
        self::assertCount(count(DemoCatalog::KNOWLEDGE), $demoDocs);
    }

    public function testEmbeddingsShowEstimateAndDeclineMakesNoApiCall(): void
    {
        $tester = $this->tester();
        $tester->setInputs(['no']);
        self::assertSame(0, $tester->execute(['--with-embeddings' => true]));

        $display = $tester->getDisplay();
        self::assertStringContainsString('Tokens estimados', $display);
        self::assertStringContainsString('Coste estimado', $display);
        self::assertSame(0, $this->embedder->calls);
    }

    public function testNonInteractiveRunNeverCallsOpenAi(): void
    {
        $tester = $this->tester();
        self::assertSame(0, $tester->execute(['--with-embeddings' => true], ['interactive' => false]));
        self::assertSame(0, $this->embedder->calls);
    }

    public function testEmbeddingsAfterConfirmation(): void
    {
        $tester = $this->tester();
        $tester->setInputs(['yes']);
        self::assertSame(0, $tester->execute(['--with-embeddings' => true]));

        self::assertSame(count(DemoCatalog::KNOWLEDGE), $this->embedder->calls);
        foreach ($this->demoChunks() as $chunk) {
            self::assertSame('openai', $chunk->getMetadata()['embedding_source']);
        }
    }

    public function testRefusesToRunInProduction(): void
    {
        $tester = $this->tester('prod');
        self::assertSame(1, $tester->execute([]));
        self::assertStringContainsString('APP_ENV=prod', $tester->getDisplay());
        self::assertSame(0, $this->embedder->calls);
        self::assertCount(0, $this->demoChunks());
    }
}
