<?php

namespace Tests\Unit;

use App\Support\Text;
use PHPUnit\Framework\TestCase;

class TextTest extends TestCase
{
    public function test_short_text_is_returned_without_tags(): void
    {
        $this->assertSame('Уборка парка', Text::excerpt('<p>Уборка   <b>парка</b></p>', 160));
    }

    public function test_long_text_is_cut_on_word_boundary_with_ellipsis(): void
    {
        $text = str_repeat('Слово ', 50);
        $excerpt = Text::excerpt($text, 160);

        $this->assertLessThanOrEqual(160, mb_strlen($excerpt));
        $this->assertStringEndsWith('Слово…', $excerpt);
    }

    public function test_word_is_not_cut_in_the_middle(): void
    {
        $this->assertSame('Очистка…', Text::excerpt('Очистка берегов', 12));
    }

    public function test_trailing_punctuation_is_removed_without_breaking_utf8(): void
    {
        // «р» в UTF-8 — D1 80; побайтный rtrim с «—» в списке испортил бы букву
        $excerpt = Text::excerpt('Мусор — пластик и бумага', 9);

        $this->assertSame('Мусор…', $excerpt);
        $this->assertTrue(mb_check_encoding($excerpt, 'UTF-8'));
    }
}
