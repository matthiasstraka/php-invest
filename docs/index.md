# PHP-Invest documentation

## Definitions
* **Asset**:
A financial asset like stocks, bonds, currency or index.
Assets cannot be traded directly but require an instrument.
Price data can be downloaded for an asset from multiple data sources.
* **Instrument**:
A tradable instrument on an asset (e.g. the underlying stock or a derivative)
* **Account**:
An account/portfolio at a broker (or a virtual portfolio)
* * Cash account: A type of account where you deposit cash that can be used to acquire several instruments
* **User**: A user of the system.
A user can own several accounts and track trades across them.
Shared accounts may be added in a future version.

## Assets
### Downloading price data
You can download price data from the internet using multiple data sources.
In order to configure the data source, you need to fill in the `Price datasource expression` field of the asset. If the field is empty, a best guess is made using the asset symbol and country code.

Currently, several data sources are implemented but depending on the asset, not all providers will work.

<!--
#### Market Watch
MARKET WATCH IS CURRENTLY UNSUPPORTED

[MarketWatch.com](https://www.marketwatch.com/) requires no special setup to download daily price data.
This is the preferred data source when no expression is used (the asset symbol and country are automatically used to query data).
If price data cannot be downloaded automatically, you can use a custom expression with one of the following formats:
  * `ticker`: Ticker short name (e.g. `aapl` for Apple stock)
  * `countrycode:ticker`: Ticker with a country prefix (e.g. `dx:dax` for the German DAX index)
  * `type:countrycode:ticker`: Ticker with a manual type (e.g. `future::gc00` for Gold futures). Note that the country code is optional.
-->

#### Alphavantage
[alphavantage.co](https://www.alphavantage.co/) requires a free (or paid) API key in order to access price data from this website.
You can [request a key](https://www.alphavantage.co/support/#api-key) yourself. This key needs to be entered in your `.env.local` file (e.g. a line with `ALPHAVANTAGE_KEY=12345`).

In order to use AlphaVantage for downloading price-data, use the `Price datasource expression` field of the asset and enter the following expression with an `AV/` prefix:
```
AV/<symbol>
```
where `<symbol>` is the ticker symbol (e.g. `AAPL` for Apple stock).
It is also possible to use a JSON string in the format
```json
{"provider": "alphavantage", "symbol": "<symbol>"}
```
Please refer to the [AlphaVantage documentation](https://www.alphavantage.co/documentation/#daily) for details on symbol names.

#### JustETF
[justetf.com](https://www.justetf.com/) requires no special setup and is able to download closing price information for stocks and ETFs.

In order to use JustETF for downloading price-data, use the `Price datasource expression` field of the asset and enter the following expression:
```
JustETF
```

#### Onvista.de
[onvista.de](https://www.onvista.de/) requires no special setup to download daily price data.
In order to use Onvista for downloading price-data, use the `Price datasource expression` field of the asset and enter following expression with an *onvista instrument id*:
```
OV/idInstrument
```
or a JSON string with additional option (see below):
```json
{"provider": "onvista", "idInstrument": "idInstrument"}
```
where `idInstrument` is a string/number that identifies the instrument (e.g. 86627 for Apple stock: `OV/86627`).

Optionally, you can add an `idNotation` via
```
OV/idInstrument@idNotation
```
or
```json
{"provider": "onvista", "idInstrument": "idInstrument", "idNotation": idNotation}
```
to select a specific market place (e.g. for Apple: `OV/86627@253929`)

Currently, the `idInstrument` and `idNotation` can be found out by analyzing network traffic of your web browser by evaluating calls to the *chart_history* API calls when looking at the charts of the asset.
Search functionality will be added at a later time (feel free to add a PR for this).

There are additional (optional) properties you can set:
  * `type`: Type like `FUND` or `STOCK` when auto-type detection fails
  * `scale`: Multiplies price data by this value (defaults to 1)

An expression with all optional fields used may look like this:
```json
{"provider": "onvista", "idInstrument": "86627", "type": "STOCK", "idNotation": 253929, "scale": 1}
```

#### Wiener Börse
[Wiener Börse](https://www.wienerborse.at/) provides daily OHLC price data without an API key.
Set the asset's `Price datasource expression` to its notation ID:
```
WB/idNotation
```
For example, `WB/281309056`. Alternatively, use a JSON expression to set optional provider settings:
```json
{"provider": "wienerboerse", "idNotation": 281309056, "scale": 0.01}
```
The optional `scale` value multiplies all OHLC prices; it defaults to `1`.

#### Frankfurter
[Frankfurter](https://www.frankfurter.dev/) provides historical exchange rates without an API key.
Set the asset's `Price datasource expression` to the base and optionally the quote currency code:
```
FR/EUR
FR/EURUSD
```
When omitted, the quote currency defaults to USD.
Alternatively, use a JSON expression:
```json
{"provider": "frankfurter", "base": "EUR", "quote": "USD", "scale": 1}
```
The `quote` currency and `scale` are optional; they default to `USD` and `1`, respectively. The quote currency must match the asset's currency.
