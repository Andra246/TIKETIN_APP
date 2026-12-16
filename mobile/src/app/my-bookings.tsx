
import { useCallback, useEffect, useState } from 'react';
import {
  View,
  Text,
  ScrollView,
  StyleSheet,
  ActivityIndicator,
  Pressable,
  RefreshControl,
} from 'react-native';
import { SafeAreaView } from 'react-native-safe-area-context';
import { StatusBar } from 'expo-status-bar';
import { useFocusEffect, router } from 'expo-router';
import AsyncStorage from '@react-native-async-storage/async-storage';
import { API_BASE_URL } from '../constants/api';

type Booking = {
  id: string;
  booking_code: string;
  booking_date: string;
  subtotal: string;
  admin_fee: string;
  discount: string;
  total_amount: string;
  status: string;
  expired_at: string;
  event_name: string;
  event_date: string;
  venue: string;
};

type BookingResponse = {
  status: string;
  message: string;
  data: {
    total: number;
    bookings: Booking[];
  };
};

const COLORS = {
  primary: '#6535D9',
  background: '#F8F7FC',
  white: '#FFFFFF',
  text: '#25204B',
  muted: '#888888',
  border: '#EAE7F2',
  green: '#219653',
  orange: '#D18B21',
  red: '#D64545',
};

// ========================================
// DATE AND TIME HELPERS
// ========================================

// Backend menyimpan expired_at dalam UTC.
const parseBackendDate = (value: string) => {
  if (!value) return null;

  const hasTimezone =
    value.endsWith('Z') ||
    /[+-]\d{2}:\d{2}$/.test(value);

  const normalizedDate = hasTimezone
    ? value
    : value.replace(' ', 'T') + 'Z';

  const date = new Date(normalizedDate);

  if (Number.isNaN(date.getTime())) {
    return null;
  }

  return date;
};

const isBookingTimeExpired = (expiredAt: string) => {
  const date = parseBackendDate(expiredAt);

  if (!date) return true;

  return Date.now() >= date.getTime();
};

const formatPrice = (price: string | number) => {
  return `Rp${Number(price || 0).toLocaleString('id-ID')}`;
};

const formatDate = (date: string) => {
  if (!date) return '-';

  return new Date(`${date.slice(0, 10)}T00:00:00`)
    .toLocaleDateString('id-ID', {
      day: 'numeric',
      month: 'long',
      year: 'numeric',
    });
};

const formatBookingDate = (date: string) => {
  if (!date) return '-';

  return new Date(date.replace(' ', 'T'))
    .toLocaleDateString('id-ID', {
      day: 'numeric',
      month: 'short',
      year: 'numeric',
    });
};

const getStatus = (status: string) => {
  switch (status.toLowerCase()) {
    case 'paid':
      return {
        label: 'Paid',
        color: COLORS.green,
        background: '#E7F7ED',
      };

    case 'pending':
      return {
        label: 'Pending',
        color: COLORS.orange,
        background: '#FFF4DE',
      };

    case 'expired':
      return {
        label: 'Expired',
        color: COLORS.red,
        background: '#FDECEC',
      };

    case 'cancelled':
      return {
        label: 'Cancelled',
        color: COLORS.red,
        background: '#FDECEC',
      };

    default:
      return {
        label: status,
        color: COLORS.muted,
        background: '#EEEEEE',
      };
  }
};

// ========================================
// MAIN SCREEN
// ========================================

export default function MyBookingsScreen() {
  const [bookings, setBookings] = useState<Booking[]>([]);
  const [total, setTotal] = useState(0);

  const [loading, setLoading] = useState(true);
  const [refreshing, setRefreshing] = useState(false);
  const [error, setError] = useState('');

  const [activeFilter, setActiveFilter] = useState('all');

  // Memperbarui waktu setiap detik agar tombol
  // otomatis hilang ketika waktu pembayaran habis.
  const [currentTime, setCurrentTime] = useState(Date.now());

  useEffect(() => {
    const interval = setInterval(() => {
      setCurrentTime(Date.now());
    }, 1000);

    return () => clearInterval(interval);
  }, []);

  // ========================================
  // FETCH BOOKINGS
  // ========================================

  const fetchBookings = async () => {
    try {
      setError('');

      const token = await AsyncStorage.getItem('authToken');

      if (!token) {
        router.replace('/auth/login');
        return;
      }

      const response = await fetch(
        `${API_BASE_URL}/api/v1/customer/bookings`,
        {
          method: 'GET',
          headers: {
            Authorization: `Bearer ${token}`,
            Accept: 'application/json',
          },
        }
      );

      const result: BookingResponse = await response.json();

      console.log('========== DATA BOOKING ==========');
      console.log(
        result.data?.bookings?.map((booking) => ({
          booking_code: booking.booking_code,
          booking_date: booking.booking_date,
          expired_at: booking.expired_at,
          status: booking.status,
        }))
      );
      console.log('WAKTU HP:', new Date().toString());
      console.log('WAKTU UTC:', new Date().toISOString());
      console.log('==================================');

      if (response.status === 401) {
        await AsyncStorage.multiRemove([
          'authToken',
          'userData',
        ]);

        router.replace('/auth/login');
        return;
      }

      if (!response.ok || result.status !== 'success') {
        throw new Error(
          result.message || 'Gagal mengambil data booking.'
        );
      }

      setBookings(result.data.bookings || []);
      setTotal(result.data.total || 0);
    } catch (err) {
      console.error('Fetch Bookings Error:', err);

      setError(
        err instanceof Error
          ? err.message
          : 'Terjadi kesalahan saat mengambil booking.'
      );
    }
  };

  // ========================================
  // LOAD WHEN SCREEN OPENS
  // ========================================

  useFocusEffect(
    useCallback(() => {
      let isActive = true;

      const loadData = async () => {
        setLoading(true);

        await fetchBookings();

        if (isActive) {
          setLoading(false);
        }
      };

      loadData();

      return () => {
        isActive = false;
      };
    }, [])
  );

  // ========================================
  // REFRESH
  // ========================================

  const handleRefresh = async () => {
    setRefreshing(true);
    await fetchBookings();
    setRefreshing(false);
  };

  // ========================================
  // OPEN TICKET PAGE
  // ========================================

  const openTicket = (booking: Booking) => {
    router.push({
      pathname: '/my-tickets',
      params: {
        bookingId: String(booking.id),
      },
    });
  };

  // ========================================
  // CONTINUE PAYMENT
  // ========================================

  const continuePayment = (booking: Booking) => {
    // Cek ulang sebelum membuka halaman pembayaran.
    if (isBookingTimeExpired(booking.expired_at)) {
      return;
    }

    router.push({
      pathname: '/payment',
      params: {
        bookingId: String(booking.id),
        bookingCode: String(booking.booking_code),
        eventName: String(booking.event_name),
        ticketName: 'Detail tiket',
        quantity: '1',
        totalAmount: String(booking.total_amount),
        expiredAt: String(booking.expired_at || ''),
      },
    });
  };

  // ========================================
  // FILTER BOOKINGS
  // ========================================

  const filteredBookings = bookings.filter((booking) => {
    if (activeFilter === 'all') return true;

    return booking.status.toLowerCase() === activeFilter;
  });

  // ========================================
  // BOOKING CARD
  // ========================================

  const BookingCard = ({ booking }: { booking: Booking }) => {
    const status = getStatus(booking.status);
    const bookingStatus = booking.status.toLowerCase();

    // Hitung status waktu berdasarkan waktu saat ini.
    const expired = isBookingTimeExpired(booking.expired_at);

    return (
      <View style={styles.bookingCard}>
        {/* EVENT INFORMATION */}

        <View style={styles.cardHeader}>
          <View style={styles.eventIcon}>
            <Text style={styles.eventIconText}>🎵</Text>
          </View>

          <View style={styles.eventInfo}>
            <Text style={styles.eventName}>
              {booking.event_name}
            </Text>

            <Text style={styles.bookingCode}>
              {booking.booking_code}
            </Text>
          </View>

          <View
            style={[
              styles.statusBadge,
              { backgroundColor: status.background },
            ]}
          >
            <Text
              style={[
                styles.statusText,
                { color: status.color },
              ]}
            >
              {status.label}
            </Text>
          </View>
        </View>

        <View style={styles.divider} />

        {/* EVENT DETAILS */}

        <View style={styles.details}>
          <View style={styles.detailRow}>
            <Text style={styles.detailLabel}>
              Tanggal Event
            </Text>

            <Text style={styles.detailValue}>
              {formatDate(booking.event_date)}
            </Text>
          </View>

          <View style={styles.detailRow}>
            <Text style={styles.detailLabel}>
              Venue
            </Text>

            <Text style={styles.detailValue}>
              {booking.venue}
            </Text>
          </View>

          <View style={styles.detailRow}>
            <Text style={styles.detailLabel}>
              Tanggal Booking
            </Text>

            <Text style={styles.detailValue}>
              {formatBookingDate(booking.booking_date)}
            </Text>
          </View>
        </View>

        <View style={styles.divider} />

        {/* PAYMENT DETAILS */}

        <View style={styles.paymentRow}>
          <View style={styles.paymentInfo}>
            <Text style={styles.paymentLabel}>
              Total Pembayaran
            </Text>

            <Text style={styles.paymentAmount}>
              {formatPrice(booking.total_amount)}
            </Text>
          </View>
        </View>

        {/* VIEW TICKET - PAID */}

        {bookingStatus === 'paid' && (
          <Pressable
            style={styles.viewTicketButton}
            onPress={() => openTicket(booking)}
          >
            <Text style={styles.viewTicketButtonText}>
              🎟 View Ticket
            </Text>
          </Pressable>
        )}

        {/* CONTINUE PAYMENT - PENDING AND NOT EXPIRED */}

        {bookingStatus === 'pending' && !expired && (
          <Pressable
            style={styles.continuePaymentButton}
            onPress={() => continuePayment(booking)}
          >
            <Text style={styles.continuePaymentButtonText}>
              Lanjutkan Pembayaran →
            </Text>
          </Pressable>
        )}

        {/* EXPIRED NOTICE */}

        {bookingStatus === 'pending' && expired && (
          <View style={styles.paymentExpiredNotice}>
            <Text style={styles.paymentExpiredNoticeText}>
              Waktu pembayaran telah habis.
            </Text>
          </View>
        )}
      </View>
    );
  };

  // ========================================
  // RENDER
  // ========================================

  return (
    <SafeAreaView style={styles.safeArea}>
      <StatusBar style="light" />

      <ScrollView
        showsVerticalScrollIndicator={false}
        refreshControl={
          <RefreshControl
            refreshing={refreshing}
            onRefresh={handleRefresh}
            colors={[COLORS.primary]}
          />
        }
        contentContainerStyle={styles.scrollContent}
      >
        {/* HEADER */}

        <View style={styles.header}>
          <Pressable
            style={styles.backButton}
            onPress={() => {
              if (router.canGoBack()) {
                router.back();
              } else {
                router.replace('/dashboard');
              }
            }}
          >
            <Text style={styles.backIcon}>‹</Text>
          </Pressable>

          <View style={styles.headerInfo}>
            <Text style={styles.logo}>TicketIn.</Text>
            <Text style={styles.headerSubtitle}>
              My Bookings
            </Text>
          </View>

          <View style={styles.headerIcon}>
            <Text style={styles.headerIconText}>🎟</Text>
          </View>
        </View>

        {/* PAGE TITLE */}

        <View style={styles.titleSection}>
          <Text style={styles.pageTitle}>
            My Bookings
          </Text>

          <Text style={styles.pageDescription}>
            Lihat seluruh riwayat pemesanan tiket konser kamu.
          </Text>
        </View>

        {/* TOTAL BOOKINGS */}

        {!loading && error === '' && (
          <View style={styles.totalCard}>
            <View>
              <Text style={styles.totalLabel}>
                Total Pemesanan
              </Text>

              <Text style={styles.totalValue}>
                {total}
              </Text>

              <Text style={styles.totalDescription}>
                Semua transaksi booking kamu
              </Text>
            </View>

            <Text style={styles.totalIcon}>🎫</Text>
          </View>
        )}

        {/* FILTER */}

        <View style={styles.filterSection}>
          <Text style={styles.filterTitle}>
            Filter Status
          </Text>

          <ScrollView
            horizontal
            showsHorizontalScrollIndicator={false}
            contentContainerStyle={styles.filterList}
          >
            {[
              { label: 'All', value: 'all' },
              { label: 'Paid', value: 'paid' },
              { label: 'Pending', value: 'pending' },
              { label: 'Expired', value: 'expired' },
              { label: 'Cancelled', value: 'cancelled' },
            ].map((filter) => (
              <Pressable
                key={filter.value}
                onPress={() => setActiveFilter(filter.value)}
                style={[
                  styles.filterButton,
                  activeFilter === filter.value &&
                    styles.filterButtonActive,
                ]}
              >
                <Text
                  style={[
                    styles.filterText,
                    activeFilter === filter.value &&
                      styles.filterTextActive,
                  ]}
                >
                  {filter.label}
                </Text>
              </Pressable>
            ))}
          </ScrollView>
        </View>

        {/* LOADING */}

        {loading && (
          <View style={styles.loadingContainer}>
            <ActivityIndicator
              size="large"
              color={COLORS.primary}
            />

            <Text style={styles.loadingText}>
              Memuat riwayat booking...
            </Text>
          </View>
        )}

        {/* ERROR */}

        {!loading && error !== '' && (
          <View style={styles.emptyContainer}>
            <Text style={styles.emptyTitle}>
              Gagal Memuat Booking
            </Text>

            <Text style={styles.emptyDescription}>
              {error}
            </Text>

            <Pressable
              style={styles.retryButton}
              onPress={handleRefresh}
            >
              <Text style={styles.retryText}>
                Coba Lagi
              </Text>
            </Pressable>
          </View>
        )}

        {/* BOOKING LIST */}

        {!loading && error === '' && (
          <View style={styles.bookingSection}>
            <View style={styles.listHeader}>
              <Text style={styles.listTitle}>
                Booking History
              </Text>

              <Text style={styles.listCount}>
                {filteredBookings.length} transaksi
              </Text>
            </View>

            {filteredBookings.length > 0 ? (
              <View style={styles.bookingList}>
                {filteredBookings.map((booking) => (
                  <BookingCard
                    key={booking.id}
                    booking={booking}
                  />
                ))}
              </View>
            ) : (
              <View style={styles.emptyContainer}>
                <Text style={styles.emptyIcon}>🎟️</Text>

                <Text style={styles.emptyTitle}>
                  Tidak Ada Booking
                </Text>

                <Text style={styles.emptyDescription}>
                  Belum ada pemesanan dengan status ini.
                </Text>
              </View>
            )}
          </View>
        )}

        {/* EXPLORE BUTTON */}

        <Pressable
          style={styles.exploreButton}
          onPress={() => router.push('/explore')}
        >
          <Text style={styles.exploreButtonText}>
            Explore Events →
          </Text>
        </Pressable>

        {/* FOOTER */}

        <View style={styles.footer}>
          <Text style={styles.footerLogo}>
            TicketIn.
          </Text>

          <Text style={styles.footerText}>
            Find your favorite events and create unforgettable memories.
          </Text>

          <Text style={styles.copyright}>
            © 2026 TicketIn. All Rights Reserved.
          </Text>
        </View>
      </ScrollView>
    </SafeAreaView>
  );
}

// ========================================
// STYLES
// ========================================

const styles = StyleSheet.create({
  safeArea: {
    flex: 1,
    backgroundColor: COLORS.background,
  },

  scrollContent: {
    paddingBottom: 20,
  },

  // HEADER

  header: {
    backgroundColor: '#25204B',
    minHeight: 85,
    paddingHorizontal: 20,
    paddingVertical: 15,
    flexDirection: 'row',
    alignItems: 'center',
  },

  backButton: {
    width: 35,
    height: 40,
    justifyContent: 'center',
  },

  backIcon: {
    color: '#FFFFFF',
    fontSize: 35,
  },

  headerInfo: {
    flex: 1,
    marginLeft: 10,
  },

  logo: {
    color: '#FFFFFF',
    fontSize: 25,
    fontWeight: 'bold',
  },

  headerSubtitle: {
    color: '#D0CBE0',
    fontSize: 11,
    marginTop: 3,
  },

  headerIcon: {
    width: 40,
    height: 40,
    borderRadius: 10,
    backgroundColor: '#41366D',
    justifyContent: 'center',
    alignItems: 'center',
  },

  headerIconText: {
    fontSize: 20,
  },

  // TITLE

  titleSection: {
    paddingHorizontal: 22,
    paddingTop: 28,
    paddingBottom: 20,
  },

  pageTitle: {
    fontSize: 25,
    fontWeight: 'bold',
    color: COLORS.text,
  },

  pageDescription: {
    color: COLORS.muted,
    fontSize: 13,
    lineHeight: 21,
    marginTop: 8,
  },

  // TOTAL CARD

  totalCard: {
    backgroundColor: '#6535D9',
    marginHorizontal: 20,
    padding: 22,
    borderRadius: 15,
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },

  totalLabel: {
    color: '#E5DBFF',
    fontSize: 13,
  },

  totalValue: {
    color: '#FFFFFF',
    fontSize: 32,
    fontWeight: 'bold',
    marginTop: 5,
  },

  totalDescription: {
    color: '#E5DBFF',
    fontSize: 11,
    marginTop: 5,
  },

  totalIcon: {
    fontSize: 42,
  },

  // FILTER

  filterSection: {
    paddingTop: 27,
    paddingBottom: 15,
  },

  filterTitle: {
    color: COLORS.text,
    fontSize: 15,
    fontWeight: 'bold',
    paddingHorizontal: 20,
    marginBottom: 13,
  },

  filterList: {
    paddingHorizontal: 20,
    gap: 9,
  },

  filterButton: {
    backgroundColor: '#FFFFFF',
    borderWidth: 1,
    borderColor: COLORS.border,
    borderRadius: 25,
    paddingHorizontal: 17,
    paddingVertical: 10,
  },

  filterButtonActive: {
    backgroundColor: COLORS.primary,
    borderColor: COLORS.primary,
  },

  filterText: {
    color: COLORS.muted,
    fontSize: 12,
    fontWeight: '600',
  },

  filterTextActive: {
    color: '#FFFFFF',
  },

  // LOADING

  loadingContainer: {
    padding: 45,
    alignItems: 'center',
  },

  loadingText: {
    color: COLORS.muted,
    fontSize: 13,
    marginTop: 12,
  },

  // BOOKING SECTION

  bookingSection: {
    paddingHorizontal: 20,
    paddingTop: 15,
  },

  listHeader: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
    marginBottom: 17,
  },

  listTitle: {
    color: COLORS.text,
    fontSize: 18,
    fontWeight: 'bold',
  },

  listCount: {
    color: COLORS.muted,
    fontSize: 11,
  },

  bookingList: {
    gap: 15,
  },

  // BOOKING CARD

  bookingCard: {
    backgroundColor: '#FFFFFF',
    padding: 16,
    borderRadius: 14,
    elevation: 2,
    shadowColor: '#000000',
    shadowOpacity: 0.04,
    shadowRadius: 5,
  },

  cardHeader: {
    flexDirection: 'row',
    alignItems: 'center',
    gap: 10,
  },

  eventIcon: {
    width: 43,
    height: 43,
    borderRadius: 11,
    backgroundColor: '#F0EAFF',
    alignItems: 'center',
    justifyContent: 'center',
  },

  eventIconText: {
    fontSize: 20,
  },

  eventInfo: {
    flex: 1,
  },

  eventName: {
    color: COLORS.text,
    fontSize: 13,
    fontWeight: 'bold',
  },

  bookingCode: {
    color: COLORS.muted,
    fontSize: 9,
    marginTop: 5,
  },

  statusBadge: {
    paddingHorizontal: 9,
    paddingVertical: 6,
    borderRadius: 20,
  },

  statusText: {
    fontSize: 10,
    fontWeight: 'bold',
  },

  divider: {
    height: 1,
    backgroundColor: COLORS.border,
    marginVertical: 14,
  },

  // DETAILS

  details: {
    gap: 8,
  },

  detailRow: {
    gap: 4,
  },

  detailLabel: {
    color: COLORS.muted,
    fontSize: 10,
  },

  detailValue: {
    color: COLORS.text,
    fontSize: 12,
    fontWeight: '600',
  },

  // PAYMENT

  paymentRow: {
    flexDirection: 'row',
    justifyContent: 'space-between',
    alignItems: 'center',
  },

  paymentInfo: {
    flex: 1,
  },

  paymentLabel: {
    color: COLORS.muted,
    fontSize: 10,
  },

  paymentAmount: {
    color: COLORS.primary,
    fontSize: 17,
    fontWeight: 'bold',
    marginTop: 5,
  },

  // VIEW TICKET

  viewTicketButton: {
    backgroundColor: COLORS.primary,
    paddingVertical: 13,
    borderRadius: 9,
    alignItems: 'center',
    marginTop: 15,
  },

  viewTicketButtonText: {
    color: '#FFFFFF',
    fontSize: 13,
    fontWeight: 'bold',
  },

  // CONTINUE PAYMENT

  continuePaymentButton: {
    backgroundColor: '#6535D9',
    paddingVertical: 13,
    borderRadius: 9,
    alignItems: 'center',
    marginTop: 15,
  },

  continuePaymentButtonText: {
    color: '#FFFFFF',
    fontSize: 13,
    fontWeight: 'bold',
  },

  // EXPIRED NOTICE

  paymentExpiredNotice: {
    backgroundColor: '#FDECEC',
    paddingVertical: 11,
    paddingHorizontal: 12,
    borderRadius: 9,
    alignItems: 'center',
    marginTop: 15,
  },

  paymentExpiredNoticeText: {
    color: '#D64545',
    fontSize: 12,
    fontWeight: '600',
  },

  // EMPTY STATE

  emptyContainer: {
    backgroundColor: '#FFFFFF',
    borderRadius: 14,
    padding: 28,
    alignItems: 'center',
    marginHorizontal: 20,
    marginTop: 15,
  },

  emptyIcon: {
    fontSize: 42,
    marginBottom: 13,
  },

  emptyTitle: {
    color: COLORS.text,
    fontSize: 16,
    fontWeight: 'bold',
  },

  emptyDescription: {
    color: COLORS.muted,
    fontSize: 12,
    lineHeight: 20,
    textAlign: 'center',
    marginTop: 9,
  },

  retryButton: {
    backgroundColor: COLORS.primary,
    paddingHorizontal: 20,
    paddingVertical: 11,
    borderRadius: 8,
    marginTop: 17,
  },

  retryText: {
    color: '#FFFFFF',
    fontWeight: 'bold',
    fontSize: 12,
  },

  // EXPLORE

  exploreButton: {
    backgroundColor: COLORS.primary,
    marginHorizontal: 20,
    marginTop: 25,
    paddingVertical: 15,
    borderRadius: 9,
    alignItems: 'center',
  },

  exploreButtonText: {
    color: '#FFFFFF',
    fontSize: 13,
    fontWeight: 'bold',
  },

  // FOOTER

  footer: {
    backgroundColor: '#25204B',
    paddingHorizontal: 25,
    paddingVertical: 30,
    alignItems: 'center',
    marginTop: 30,
  },

  footerLogo: {
    color: '#A98AFF',
    fontSize: 26,
    fontWeight: 'bold',
  },

  footerText: {
    color: '#D0CBE0',
    fontSize: 12,
    textAlign: 'center',
    lineHeight: 20,
    marginTop: 10,
  },

  copyright: {
    color: '#BBB5D0',
    fontSize: 10,
    marginTop: 22,
  },
});
