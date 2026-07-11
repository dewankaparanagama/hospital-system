from abc import ABC, abstractmethod
import pandas as pd

class BaseDataFeed(ABC):
    """
    Me base class eken anith hama market data class ekakma inherit wenawa.
    Meken encapsulation saha polymorphism achieve karanawa.
    """
    def __init__(self, symbol: str, timeframe: str):
        self.symbol = symbol
        self.timeframe = timeframe

    @abstractmethod
    def fetch_data(self, limit: int) -> pd.DataFrame:
        """Kaling thibba candle data ganna method eka"""
        pass