<?php

namespace Tests\Unit;

use App\Services\CurrencyService;
use InvalidArgumentException;
use Tests\TestCase;

/**
 * Tests for CurrencyService
 * 
 * Requirements: 8.3, 8.4, 8.5
 */
class CurrencyServiceTest extends TestCase
{
    protected CurrencyService $currencyService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->currencyService = new CurrencyService();
    }

    /** @test */
    public function it_formats_usd_correctly()
    {
        $formatted = $this->currencyService->format(1234.56, 'USD');
        
        $this->assertEquals('$1,234.56', $formatted);
    }

    /** @test */
    public function it_formats_eur_correctly()
    {
        $formatted = $this->currencyService->format(1234.56, 'EUR');
        
        $this->assertEquals('€1.234,56', $formatted);
    }

    /** @test */
    public function it_formats_gbp_correctly()
    {
        $formatted = $this->currencyService->format(1234.56, 'GBP');
        
        $this->assertEquals('£1,234.56', $formatted);
    }

    /** @test */
    public function it_formats_jpy_without_decimals()
    {
        $formatted = $this->currencyService->format(1234.56, 'JPY');
        
        $this->assertEquals('¥1,235', $formatted);
    }

    /** @test */
    public function it_formats_without_symbol()
    {
        $formatted = $this->currencyService->format(1234.56, 'USD', false);
        
        $this->assertEquals('1,234.56', $formatted);
    }

    /** @test */
    public function it_uses_default_currency_when_none_specified()
    {
        $formatted = $this->currencyService->format(100);
        
        $this->assertStringStartsWith('$', $formatted);
        $this->assertStringContainsString('100', $formatted);
    }

    /** @test */
    public function it_throws_exception_for_unsupported_currency_format()
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Currency XYZ is not supported');
        
        $this->currencyService->format(100, 'XYZ');
    }

    /** @test */
    public function it_converts_usd_to_eur()
    {
        $converted = $this->currencyService->convert(100, 'USD', 'EUR');
        
        $this->assertEquals(92.0, $converted);
    }

    /** @test */
    public function it_converts_eur_to_gbp()
    {
        // EUR to USD: 100 / 0.92 = 108.70
        // USD to GBP: 108.70 * 0.79 = 85.87
        $converted = $this->currencyService->convert(100, 'EUR', 'GBP');
        
        $this->assertEqualsWithDelta(85.87, $converted, 0.01);
    }

    /** @test */
    public function it_converts_same_currency_returns_same_amount()
    {
        $converted = $this->currencyService->convert(100, 'USD', 'USD');
        
        $this->assertEquals(100.0, $converted);
    }

    /** @test */
    public function it_rounds_conversion_to_currency_decimals()
    {
        // Convert to JPY (0 decimals)
        $converted = $this->currencyService->convert(100, 'USD', 'JPY');
        
        $this->assertEquals(14950.0, $converted);
        $this->assertEquals(0, strlen(substr(strrchr($converted, "."), 1)));
    }

    /** @test */
    public function it_throws_exception_for_unsupported_source_currency()
    {
        $this->expectException(InvalidArgumentException::class);
        
        $this->currencyService->convert(100, 'XYZ', 'USD');
    }

    /** @test */
    public function it_throws_exception_for_unsupported_target_currency()
    {
        $this->expectException(InvalidArgumentException::class);
        
        $this->currencyService->convert(100, 'USD', 'XYZ');
    }

    /** @test */
    public function it_formats_and_converts_in_one_step()
    {
        $result = $this->currencyService->formatAndConvert(100, 'USD', 'EUR');
        
        $this->assertEquals('€92,00', $result);
    }

    /** @test */
    public function it_checks_if_currency_is_supported()
    {
        $this->assertTrue($this->currencyService->isSupported('USD'));
        $this->assertTrue($this->currencyService->isSupported('EUR'));
        $this->assertTrue($this->currencyService->isSupported('GBP'));
        $this->assertFalse($this->currencyService->isSupported('XYZ'));
    }

    /** @test */
    public function it_returns_list_of_supported_currencies()
    {
        $currencies = $this->currencyService->getSupportedCurrencies();
        
        $this->assertIsArray($currencies);
        $this->assertArrayHasKey('USD', $currencies);
        $this->assertArrayHasKey('EUR', $currencies);
        
        $this->assertArrayHasKey('code', $currencies['USD']);
        $this->assertArrayHasKey('name', $currencies['USD']);
        $this->assertArrayHasKey('symbol', $currencies['USD']);
        
        $this->assertEquals('USD', $currencies['USD']['code']);
        $this->assertEquals('US Dollar', $currencies['USD']['name']);
        $this->assertEquals('$', $currencies['USD']['symbol']);
    }

    /** @test */
    public function it_gets_currency_information()
    {
        $currency = $this->currencyService->getCurrency('USD');
        
        $this->assertIsArray($currency);
        $this->assertEquals('US Dollar', $currency['name']);
        $this->assertEquals('$', $currency['symbol']);
        $this->assertEquals('USD', $currency['code']);
        $this->assertEquals(2, $currency['decimals']);
    }

    /** @test */
    public function it_throws_exception_for_unsupported_currency_info()
    {
        $this->expectException(InvalidArgumentException::class);
        
        $this->currencyService->getCurrency('XYZ');
    }

    /** @test */
    public function it_gets_currency_symbol()
    {
        $this->assertEquals('$', $this->currencyService->getSymbol('USD'));
        $this->assertEquals('€', $this->currencyService->getSymbol('EUR'));
        $this->assertEquals('£', $this->currencyService->getSymbol('GBP'));
        $this->assertEquals('¥', $this->currencyService->getSymbol('JPY'));
    }

    /** @test */
    public function it_throws_exception_for_unsupported_currency_symbol()
    {
        $this->expectException(InvalidArgumentException::class);
        
        $this->currencyService->getSymbol('XYZ');
    }

    /** @test */
    public function it_calculates_exchange_rate_between_currencies()
    {
        $rate = $this->currencyService->getExchangeRate('USD', 'EUR');
        
        $this->assertEquals(0.92, $rate);
    }

    /** @test */
    public function it_returns_one_for_same_currency_exchange_rate()
    {
        $rate = $this->currencyService->getExchangeRate('USD', 'USD');
        
        $this->assertEquals(1.0, $rate);
    }

    /** @test */
    public function it_calculates_cross_currency_exchange_rates()
    {
        // EUR to GBP: (0.79 / 0.92) = 0.8587
        $rate = $this->currencyService->getExchangeRate('EUR', 'GBP');
        
        $this->assertEqualsWithDelta(0.8587, $rate, 0.0001);
    }

    /** @test */
    public function it_gets_default_currency()
    {
        $default = $this->currencyService->getDefaultCurrency();
        
        $this->assertEquals('USD', $default);
    }

    /** @test */
    public function it_parses_formatted_usd_string()
    {
        $parsed = $this->currencyService->parse('$1,234.56', 'USD');
        
        $this->assertEquals(1234.56, $parsed);
    }

    /** @test */
    public function it_parses_formatted_eur_string()
    {
        $parsed = $this->currencyService->parse('€1.234,56', 'EUR');
        
        $this->assertEquals(1234.56, $parsed);
    }

    /** @test */
    public function it_parses_formatted_gbp_string()
    {
        $parsed = $this->currencyService->parse('£1,234.56', 'GBP');
        
        $this->assertEquals(1234.56, $parsed);
    }

    /** @test */
    public function it_parses_string_without_symbol()
    {
        $parsed = $this->currencyService->parse('1,234.56', 'USD');
        
        $this->assertEquals(1234.56, $parsed);
    }

    /** @test */
    public function it_parses_using_default_currency()
    {
        $parsed = $this->currencyService->parse('$100.00');
        
        $this->assertEquals(100.0, $parsed);
    }

    /** @test */
    public function it_throws_exception_for_unsupported_currency_parse()
    {
        $this->expectException(InvalidArgumentException::class);
        
        $this->currencyService->parse('100', 'XYZ');
    }

    /** @test */
    public function it_handles_large_numbers()
    {
        $formatted = $this->currencyService->format(1234567.89, 'USD');
        
        $this->assertEquals('$1,234,567.89', $formatted);
    }

    /** @test */
    public function it_handles_small_decimal_numbers()
    {
        $formatted = $this->currencyService->format(0.01, 'USD');
        
        $this->assertEquals('$0.01', $formatted);
    }

    /** @test */
    public function it_handles_zero_amount()
    {
        $formatted = $this->currencyService->format(0, 'USD');
        
        $this->assertEquals('$0.00', $formatted);
    }

    /** @test */
    public function it_handles_negative_amounts()
    {
        $formatted = $this->currencyService->format(-100.50, 'USD');
        
        $this->assertEquals('$-100.50', $formatted);
    }

    /** @test */
    public function it_converts_all_supported_currencies()
    {
        $currencies = ['USD', 'EUR', 'GBP', 'JPY', 'CAD', 'AUD', 'CHF', 'CNY'];
        
        foreach ($currencies as $from) {
            foreach ($currencies as $to) {
                $converted = $this->currencyService->convert(100, $from, $to);
                
                $this->assertIsFloat($converted);
                $this->assertGreaterThan(0, $converted);
            }
        }
    }

    /** @test */
    public function it_maintains_precision_in_conversions()
    {
        // Convert USD to EUR and back
        $eurAmount = $this->currencyService->convert(100, 'USD', 'EUR');
        $usdAmount = $this->currencyService->convert($eurAmount, 'EUR', 'USD');
        
        $this->assertEqualsWithDelta(100.0, $usdAmount, 0.01);
    }

    /** @test */
    public function it_formats_all_supported_currencies()
    {
        $currencies = ['USD', 'EUR', 'GBP', 'JPY', 'CAD', 'AUD', 'CHF', 'CNY'];
        
        foreach ($currencies as $currency) {
            $formatted = $this->currencyService->format(1234.56, $currency);
            
            $this->assertIsString($formatted);
            $this->assertNotEmpty($formatted);
        }
    }
}
