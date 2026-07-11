import ccxt
import pandas as pd
from app.data_feeds.base_feed import BaseDataFeed


class CryptoDataFeed(BaseDataFeed):
    def __init__(self, symbol: str, timeframe: str):
        super().__init__(symbol, timeframe)
        # Binance exchange eka connect karanawa (API keys nathuwa public spot data ganna)
        self.exchange = ccxt.binance({'enableRateLimit': True})

    def fetch_data(self, limit: int = 500) -> pd.DataFrame:
        print(f"Fetching Institutional Crypto data for {self.symbol}...")

        # CCXT eken OHLCV data gannawa
        bars = self.exchange.fetch_ohlcv(self.symbol, timeframe=self.timeframe, limit=limit)

        # Data tika Pandas DataFrame ekakata dala format karanawa
        df = pd.DataFrame(bars, columns=['timestamp', 'open', 'high', 'low', 'close', 'volume'])

        # Timestamp eka readable date ekakata harawanawa
        df['timestamp'] = pd.to_datetime(df['timestamp'], unit='ms')

        return df